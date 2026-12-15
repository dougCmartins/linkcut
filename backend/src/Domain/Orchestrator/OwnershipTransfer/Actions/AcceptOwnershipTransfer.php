<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Actions;

use Domain\Identity\Actions\ChangeUserRole;
use Domain\Identity\Actions\EnsureUserPassword;
use Domain\Identity\Data\UserPasswordConfirmationData;
use Domain\Identity\Data\UserRoleChangeData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferData;
use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Domain\Orchestrator\OwnershipTransfer\Exceptions\OwnershipTransferExpiredException;
use Domain\Orchestrator\OwnershipTransfer\Exceptions\OwnershipTransferInvalidTargetException;
use Domain\Orchestrator\OwnershipTransfer\Exceptions\OwnershipTransferNotFoundException;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Notifications\OwnershipTransferAcceptedNotification;
use Domain\Team\Actions\PlaceStaffInUnit;
use Domain\Team\Data\PlaceStaffData;
use Domain\Team\Models\Staff;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Actions\ChangeOrganizationOwner;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Data\OrganizationOwnerChangeData;
use Domain\Tenant\Exceptions\TenantNotResolvedException;
use Domain\Tenant\Models\Organization;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The target barber takes the account with their own password (D9). One transaction, with the request row locked
 * (`lockForUpdate`): a second accept waits, then finds it no longer `pending` and gets 404, so only one counts.
 *
 * What changes: `organizations.owner_user_id`, the two roles, the old owner's staff row (D10: active barber, switches
 * off, like an invite) and the request. `users.tenant_id` stays (each one keeps their own unit) and no session is
 * revoked: the role is read on every request.
 */
final class AcceptOwnershipTransfer
{
    public function __construct(
        private readonly EnsureUserPassword $ensurePassword,
        private readonly ExpireStaleOwnershipTransfers $expireStale,
        private readonly ChangeOrganizationOwner $changeOwner,
        private readonly ChangeUserRole $changeRole,
        private readonly PlaceStaffInUnit $placeStaff,
        private readonly CurrentTenant $currentTenant,
        private readonly ListOwnershipCandidates $listCandidates,
        private readonly MapOwnershipTransfer $map,
    ) {}

    public function handle(UserPasswordConfirmationData $data): OwnershipTransferData
    {
        /** @var User $user */
        $user = Auth::user();
        $organizationId = $user->organization_id;
        if (! $organizationId) {
            throw new TenantNotResolvedException;
        }

        $transfer = DB::transaction(function () use ($data, $user, $organizationId): OwnershipTransfer {
            $transfer = OwnershipTransfer::query()
                ->where('organization_id', $organizationId)
                ->where('to_user_id', $user->id)
                ->where('status', OwnershipTransferStatus::Pending->value)
                ->lockForUpdate()
                ->first();
            if ($transfer === null) {
                throw new OwnershipTransferNotFoundException;
            }
            if ($transfer->expires_at->lte(now())) {
                $this->expireStale->handle($organizationId);

                return $transfer->refresh();
            }
            // The request is old news if the target stopped being eligible (D11) or the owner changed since it was made.
            $stillValid = Organization::query()->whereKey($organizationId)->value('owner_user_id') === $transfer->from_user_id
                && $this->listCandidates->handle($organizationId, $user->id) !== [];
            if (! $stillValid) {
                $this->closeAs($transfer, OwnershipTransferStatus::Canceled);

                return $transfer;
            }
            $this->ensurePassword->handle($data);

            $transfer->update([
                'status' => OwnershipTransferStatus::Accepted->value,
                'pending_organization_id' => null,
                'resolved_at' => now(),
            ]);
            $this->changeOwner->handle(new OrganizationOwnerChangeData(organization_id: $organizationId, owner_user_id: $user->id));
            $this->changeRole->handle(new UserRoleChangeData(user_id: (int) $transfer->from_user_id, role: UserRole::Barber));
            $this->changeRole->handle(new UserRoleChangeData(user_id: $user->id, role: UserRole::Owner));
            $this->keepPreviousOwnerAsBarber((int) $transfer->from_user_id);

            return $transfer;
        });

        // Outside the transaction: the expired row must stay `expired`, then the caller learns why.
        if ($transfer->status === OwnershipTransferStatus::Expired) {
            throw new OwnershipTransferExpiredException;
        }
        if ($transfer->status === OwnershipTransferStatus::Canceled) {
            throw new OwnershipTransferInvalidTargetException;
        }

        $this->tellBoth($transfer, $user);
        Log::info('ownership_transfer_accepted', ['organization_id' => $organizationId, 'transfer_id' => $transfer->id]);

        return $this->map->handle($transfer);
    }

    /** Her staff row on her own unit: the one that already exists (reactivated if needed) or a new one; all switches off. */
    private function keepPreviousOwnerAsBarber(int $previousOwnerId): void
    {
        $previous = User::query()->findOrFail($previousOwnerId);
        $this->currentTenant->run((int) $previous->tenant_id, function () use ($previous): void {
            $hadRow = Staff::query()->where('user_id', $previous->id)->exists();
            $staffId = $this->placeStaff->handle(new PlaceStaffData(
                user_id: $previous->id,
                name: $previous->name,
                avatar: null,
                from_staff_id: 0,
                keep_permissions: false,
            ));
            if (! $hadRow) {
                SeedStaffSchedule::forStaff((int) $previous->tenant_id, $staffId);
            }
        });
    }

    private function closeAs(OwnershipTransfer $transfer, OwnershipTransferStatus $status): void
    {
        $transfer->update(['status' => $status->value, 'pending_organization_id' => null, 'resolved_at' => now()]);
    }

    private function tellBoth(OwnershipTransfer $transfer, User $newOwner): void
    {
        $previous = User::query()->findOrFail($transfer->from_user_id);
        $shopName = (string) Organization::query()->whereKey($transfer->organization_id)->value('name');
        $date = $transfer->resolved_at->timezone(config('app.timezone'))->format('d/m/Y');

        $newOwner->notify(new OwnershipTransferAcceptedNotification(true, $previous->name, $shopName, $date));
        $previous->notify(new OwnershipTransferAcceptedNotification(false, $newOwner->name, $shopName, $date));
    }
}

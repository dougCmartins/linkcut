<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Actions;

use Domain\Identity\Actions\EnsureUserPassword;
use Domain\Identity\Data\UserPasswordConfirmationData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferData;
use Domain\Orchestrator\OwnershipTransfer\Data\RequestOwnershipTransferData;
use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Domain\Orchestrator\OwnershipTransfer\Exceptions\OwnershipTransferInvalidTargetException;
use Domain\Orchestrator\OwnershipTransfer\Exceptions\OwnershipTransferPendingException;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Notifications\OwnershipTransferRequestedNotification;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Tenant\Exceptions\TenantNotResolvedException;
use Domain\Tenant\Models\Organization;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * The owner asks a barber of the organization to take the account (D9), with her own password.
 *
 * One `pending` per organization: the check below gives the friendly 409, and the UNIQUE
 * `pending_organization_id` column (NULL once resolved) is the guarantee under concurrency. Chosen over a
 * lockForUpdate-only check because the lock does nothing on SQLite and a gap lock on an absent row invites deadlocks
 * on MySQL, while the unique index is atomic on both and needs no transaction.
 */
final class RequestOwnershipTransfer
{
    private const VALID_DAYS = 7;

    public function __construct(
        private readonly EnsureUserPassword $ensurePassword,
        private readonly ExpireStaleOwnershipTransfers $expireStale,
        private readonly ListOwnershipCandidates $listCandidates,
        private readonly MapOwnershipTransfer $map,
    ) {}

    public function handle(RequestOwnershipTransferData $data): OwnershipTransferData
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }
        $organizationId = $user->organization_id;
        if (! $organizationId) {
            throw new TenantNotResolvedException;
        }
        $this->ensurePassword->handle(new UserPasswordConfirmationData(password: $data->password));

        $this->expireStale->handle($organizationId);
        $hasPending = OwnershipTransfer::query()
            ->where('organization_id', $organizationId)
            ->where('status', OwnershipTransferStatus::Pending->value)
            ->exists();
        if ($hasPending) {
            throw new OwnershipTransferPendingException;
        }
        if ($this->listCandidates->handle($organizationId, $data->to_user_id) === []) {
            throw new OwnershipTransferInvalidTargetException;
        }

        try {
            $transfer = OwnershipTransfer::query()->create([
                'organization_id' => $organizationId,
                'from_user_id' => $user->id,
                'to_user_id' => $data->to_user_id,
                'status' => OwnershipTransferStatus::Pending->value,
                'pending_organization_id' => $organizationId,
                'expires_at' => now()->addDays(self::VALID_DAYS),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new OwnershipTransferPendingException;
        }

        $target = User::query()->findOrFail($data->to_user_id);
        $shopName = (string) Organization::query()->whereKey($organizationId)->value('name');
        $target->notify(new OwnershipTransferRequestedNotification(
            ownerName: $user->name,
            shopName: $shopName,
            expiresOn: $transfer->expires_at->timezone(config('app.timezone'))->format('d/m/Y'),
        ));
        Log::info('ownership_transfer_requested', ['organization_id' => $organizationId, 'transfer_id' => $transfer->id]);

        return $this->map->handle($transfer);
    }
}

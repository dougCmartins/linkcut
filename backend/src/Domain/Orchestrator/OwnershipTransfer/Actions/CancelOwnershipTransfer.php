<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferData;
use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Domain\Orchestrator\OwnershipTransfer\Exceptions\OwnershipTransferNotFoundException;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Tenant\Exceptions\TenantNotResolvedException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/** The owner withdraws the pending request. Nobody changes role; the target can no longer accept (404). */
final class CancelOwnershipTransfer
{
    public function __construct(
        private readonly ExpireStaleOwnershipTransfers $expireStale,
        private readonly MapOwnershipTransfer $map,
    ) {}

    public function handle(): OwnershipTransferData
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
        $this->expireStale->handle($organizationId);

        $transfer = OwnershipTransfer::query()
            ->where('organization_id', $organizationId)
            ->where('status', OwnershipTransferStatus::Pending->value)
            ->first();
        if ($transfer === null) {
            throw new OwnershipTransferNotFoundException;
        }
        // Conditional on `pending`: a concurrent accept (T10) must not be overwritten.
        $changed = OwnershipTransfer::query()
            ->whereKey($transfer->id)
            ->where('status', OwnershipTransferStatus::Pending->value)
            ->update([
                'status' => OwnershipTransferStatus::Canceled->value,
                'pending_organization_id' => null,
                'resolved_at' => now(),
            ]);
        if ($changed === 0) {
            throw new OwnershipTransferNotFoundException;
        }
        $transfer->refresh();
        Log::info('ownership_transfer_canceled', ['organization_id' => $organizationId, 'transfer_id' => $transfer->id]);

        return $this->map->handle($transfer);
    }
}

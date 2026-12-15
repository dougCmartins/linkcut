<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Actions;

use Domain\Identity\Models\User;
use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferData;
use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Domain\Orchestrator\OwnershipTransfer\Exceptions\OwnershipTransferNotFoundException;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;
use Domain\Tenant\Exceptions\TenantNotResolvedException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/** The target barber says no. Nobody changes role; the request closes and the owner may ask again. No password needed: nothing is given up. */
final class DeclineOwnershipTransfer
{
    public function __construct(
        private readonly ExpireStaleOwnershipTransfers $expireStale,
        private readonly MapOwnershipTransfer $map,
    ) {}

    public function handle(): OwnershipTransferData
    {
        /** @var User $user */
        $user = Auth::user();
        $organizationId = $user->organization_id;
        if (! $organizationId) {
            throw new TenantNotResolvedException;
        }
        $this->expireStale->handle($organizationId);

        $transfer = OwnershipTransfer::query()
            ->where('organization_id', $organizationId)
            ->where('to_user_id', $user->id)
            ->where('status', OwnershipTransferStatus::Pending->value)
            ->first();
        if ($transfer === null) {
            throw new OwnershipTransferNotFoundException;
        }
        // Conditional on `pending`: a concurrent accept or cancel must not be overwritten.
        $changed = OwnershipTransfer::query()
            ->whereKey($transfer->id)
            ->where('status', OwnershipTransferStatus::Pending->value)
            ->update([
                'status' => OwnershipTransferStatus::Declined->value,
                'pending_organization_id' => null,
                'resolved_at' => now(),
            ]);
        if ($changed === 0) {
            throw new OwnershipTransferNotFoundException;
        }
        $transfer->refresh();
        Log::info('ownership_transfer_declined', ['organization_id' => $organizationId, 'transfer_id' => $transfer->id]);

        return $this->map->handle($transfer);
    }
}

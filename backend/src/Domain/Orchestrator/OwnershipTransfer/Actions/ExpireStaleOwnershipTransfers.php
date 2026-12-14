<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Actions;

use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;

/** No job: a pending transfer past `expires_at` becomes `expired` when someone reads or writes (spec section 6). */
final class ExpireStaleOwnershipTransfers
{
    public function handle(int $organizationId): void
    {
        OwnershipTransfer::query()
            ->where('organization_id', $organizationId)
            ->where('status', OwnershipTransferStatus::Pending->value)
            ->where('expires_at', '<=', now())
            ->update([
                'status' => OwnershipTransferStatus::Expired->value,
                'pending_organization_id' => null,
                'resolved_at' => now(),
            ]);
    }
}

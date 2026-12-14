<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Actions;

use Domain\Identity\Models\User;
use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferData;
use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferPersonData;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;

/** A transfer as the API shows it; the two names come in one query. */
final class MapOwnershipTransfer
{
    public function handle(OwnershipTransfer $transfer): OwnershipTransferData
    {
        $names = User::query()->whereIn('id', [$transfer->from_user_id, $transfer->to_user_id])->pluck('name', 'id');

        return new OwnershipTransferData(
            id: (int) $transfer->id,
            status: $transfer->status->value,
            from_user: new OwnershipTransferPersonData((int) $transfer->from_user_id, (string) ($names[$transfer->from_user_id] ?? '')),
            to_user: new OwnershipTransferPersonData((int) $transfer->to_user_id, (string) ($names[$transfer->to_user_id] ?? '')),
            expires_at: $transfer->expires_at->toIso8601String(),
        );
    }
}

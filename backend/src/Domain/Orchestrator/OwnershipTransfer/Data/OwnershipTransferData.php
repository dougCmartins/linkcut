<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Data;

use Spatie\LaravelData\Data;

final class OwnershipTransferData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $status,
        public readonly OwnershipTransferPersonData $from_user,
        public readonly OwnershipTransferPersonData $to_user,
        public readonly string $expires_at,
    ) {}
}

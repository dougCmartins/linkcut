<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Data;

use Spatie\LaravelData\Data;

final class OwnershipTransferPersonData extends Data
{
    public function __construct(
        public readonly int $user_id,
        public readonly string $name,
    ) {}
}

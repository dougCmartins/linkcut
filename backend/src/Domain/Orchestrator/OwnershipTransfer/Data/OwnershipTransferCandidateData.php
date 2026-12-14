<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Data;

use Spatie\LaravelData\Data;

/** A barber of the organization who can become the account owner. */
final class OwnershipTransferCandidateData extends Data
{
    public function __construct(
        public readonly int $user_id,
        public readonly string $name,
        public readonly string $unit_name,
    ) {}
}

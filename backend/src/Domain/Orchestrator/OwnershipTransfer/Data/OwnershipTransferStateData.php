<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Data;

use Spatie\LaravelData\Data;

/** What the screen needs: the owner sees `pending` and `candidates`; the target barber sees `incoming`. */
final class OwnershipTransferStateData extends Data
{
    /**
     * @param  list<OwnershipTransferCandidateData>  $candidates
     */
    public function __construct(
        public readonly ?OwnershipTransferData $pending,
        public readonly array $candidates,
        public readonly ?OwnershipTransferData $incoming,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Spatie\LaravelData\Data;

/** Cash received on tabs that is still outside the cash register, waiting for "Incluir no caixa" (R7). */
final class UnassignedCashData extends Data
{
    public function __construct(
        public readonly int $total_in_cents,
        public readonly int $count,
    ) {}
}

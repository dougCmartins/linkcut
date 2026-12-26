<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Domain\Cashier\Enums\CashMovementKind;
use Spatie\LaravelData\Data;

final class CashKindTotalData extends Data
{
    public function __construct(
        public readonly CashMovementKind $kind,
        public readonly int $total_in_cents,
    ) {}
}

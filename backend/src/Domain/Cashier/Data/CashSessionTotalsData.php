<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Spatie\LaravelData\Data;

final class CashSessionTotalsData extends Data
{
    public function __construct(
        public readonly int $supplies_in_cents,
        public readonly int $withdrawals_in_cents,
        public readonly int $expenses_in_cents,
        public readonly int $advances_in_cents,
        public readonly int $expected_in_cents,
    ) {}
}

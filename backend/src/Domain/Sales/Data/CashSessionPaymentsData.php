<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

final class CashSessionPaymentsData extends Data
{
    public function __construct(
        public readonly int $total_in_cents,
        public readonly int $count,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

/** One cash sale of a tab: which tab, whose name is on it, how much and when it was received. */
final class CashPaymentData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $tab_id,
        public readonly ?string $client_name,
        public readonly int $amount_in_cents,
        public readonly string $paid_at,
    ) {}
}

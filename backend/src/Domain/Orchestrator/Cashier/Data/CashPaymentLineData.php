<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Spatie\LaravelData\Data;

/** A cash sale as the cash session detail shows it: the tab, the client on it, the amount and the time. */
final class CashPaymentLineData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $tab_id,
        public readonly ?string $client_name,
        public readonly int $amount_in_cents,
        public readonly string $paid_at,
    ) {}
}

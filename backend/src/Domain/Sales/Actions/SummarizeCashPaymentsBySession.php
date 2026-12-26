<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\CashSessionPaymentsData;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Models\TabPayment;

/** Cash received on tabs that belongs to one cash session of the current tenant. */
final class SummarizeCashPaymentsBySession
{
    public function handle(int $cashSessionId): CashSessionPaymentsData
    {
        $totals = TabPayment::query()
            ->where('cash_session_id', $cashSessionId)
            ->where('method', PaymentMethod::Cash)
            ->selectRaw('count(*) as entries, coalesce(sum(amount_in_cents), 0) as total')
            ->toBase()
            ->first();

        return new CashSessionPaymentsData(
            total_in_cents: (int) $totals->total,
            count: (int) $totals->entries,
        );
    }
}

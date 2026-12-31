<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\CashSessionPaymentsData;
use Domain\Sales\Support\UnassignedCashPayments;

/** How much cash of the current tenant is still outside any cash session, and how many payments (R7). One query. */
final class SummarizeUnassignedCashPayments
{
    public function handle(string $fromDate, bool $onlyThatDate): CashSessionPaymentsData
    {
        $totals = UnassignedCashPayments::query($fromDate, $onlyThatDate)
            ->selectRaw('count(*) as entries, coalesce(sum(tab_payments.amount_in_cents), 0) as total')
            ->toBase()
            ->first();

        return new CashSessionPaymentsData(
            total_in_cents: (int) $totals->total,
            count: (int) $totals->entries,
        );
    }
}

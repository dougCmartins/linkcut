<?php

declare(strict_types=1);

namespace Domain\Sales\Support;

use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Models\TabPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * Cash received on tabs of the current tenant that belongs to no cash session yet, from tabs dated on or after the
 * business date of the session that would take it (R7). One place, so the summary and the attachment never drift
 * apart. The join carries the tenant too: the scope of TabPayment alone would not bound the tabs side.
 */
final class UnassignedCashPayments
{
    /** @return Builder<TabPayment> */
    public static function query(string $fromDate): Builder
    {
        return TabPayment::query()
            ->join('tabs', static function (JoinClause $join): void {
                $join->on('tabs.id', '=', 'tab_payments.tab_id')->on('tabs.tenant_id', '=', 'tab_payments.tenant_id');
            })
            ->whereNull('tab_payments.cash_session_id')
            ->where('tab_payments.method', PaymentMethod::Cash)
            ->where('tabs.date', '>=', $fromDate);
    }
}

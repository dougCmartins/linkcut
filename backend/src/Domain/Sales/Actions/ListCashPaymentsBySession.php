<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Carbon\CarbonImmutable;
use Domain\Sales\Data\CashPaymentData;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Models\TabPayment;
use Illuminate\Database\Query\JoinClause;

/**
 * The cash sales of one cash session of the current tenant, newest first. The client name is read from the tab, never
 * copied: deleting the client account anonymizes it there (AnonymizeTabClients). One query for any number of sales.
 */
final class ListCashPaymentsBySession
{
    /** @return list<CashPaymentData> */
    public function handle(int $cashSessionId): array
    {
        $rows = TabPayment::query()
            ->join('tabs', static function (JoinClause $join): void {
                $join->on('tabs.id', '=', 'tab_payments.tab_id')->on('tabs.tenant_id', '=', 'tab_payments.tenant_id');
            })
            ->where('tab_payments.cash_session_id', $cashSessionId)
            ->where('tab_payments.method', PaymentMethod::Cash)
            ->orderByDesc('tab_payments.id')
            ->toBase()
            ->get([
                'tab_payments.id',
                'tab_payments.tab_id',
                'tab_payments.amount_in_cents',
                'tab_payments.created_at',
                'tabs.client_name',
            ]);

        return $rows
            ->map(static fn (object $row): CashPaymentData => new CashPaymentData(
                id: (int) $row->id,
                tab_id: (int) $row->tab_id,
                client_name: $row->client_name === null ? null : (string) $row->client_name,
                amount_in_cents: (int) $row->amount_in_cents,
                paid_at: CarbonImmutable::parse((string) $row->created_at)->toIso8601String(),
            ))
            ->all();
    }
}

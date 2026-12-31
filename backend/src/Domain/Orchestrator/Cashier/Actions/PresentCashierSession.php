<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Support\CashSessionTotals;
use Domain\Orchestrator\Cashier\Data\CashierMovementData;
use Domain\Orchestrator\Cashier\Data\CashierSessionData;
use Domain\Orchestrator\Cashier\Data\CashPaymentLineData;
use Domain\Sales\Actions\ListCashPaymentsBySession;
use Domain\Sales\Actions\SummarizeCashPaymentsBySession;
use Domain\Sales\Data\CashPaymentData;
use Domain\Team\Actions\ListStaffNames;
use Domain\Tenant\Context\TenantClock;
use InvalidArgumentException;
use Spatie\LaravelData\DataCollection;

/**
 * A cash session as the screen shows it. While open, the cash sales and the expected balance are computed now; once
 * closed, they are the recorded ones. The totals per kind come from the movements of the session or, in a list, from
 * the sums the caller already read; with neither, they would silently be 0, so the call is refused.
 */
final class PresentCashierSession
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly SummarizeCashPaymentsBySession $summarizeCashPayments,
        private readonly ListCashPaymentsBySession $listCashPayments,
        private readonly ListStaffNames $listStaffNames,
        private readonly TenantClock $clock,
    ) {}

    /**
     * @param  array<string, int>|null  $sumByKind  total per CashMovementKind value, for a session read without its movements
     * @param  bool  $withCashSales  reads the cash sales of the session (one query): only its detail shows them
     */
    public function handle(CashSessionData $session, ?array $sumByKind = null, bool $withCashSales = false): CashierSessionData
    {
        $this->assertOperator->handle();

        if ($session->movements === null && $sumByKind === null) {
            throw new InvalidArgumentException('A cash session needs its movements, or their sums, to be presented.');
        }

        $movements = $session->movements?->toCollection() ?? collect();
        $isOpen = $session->status === CashSessionStatus::Open;
        $cashSales = $isOpen
            ? $this->summarizeCashPayments->handle($session->id)->total_in_cents
            : $session->cash_sales_in_cents;
        $totals = CashSessionTotals::compute(
            $session->opening_in_cents,
            $cashSales,
            $sumByKind ?? $movements
                ->groupBy(static fn (CashMovementData $movement): string => $movement->kind->value)
                ->map(static fn ($ofKind): int => (int) $ofKind->sum('amount_in_cents'))
                ->all(),
        );
        // Only ids of movements already read from the current tenant: ListStaffNames is not tenant scoped.
        $names = $this->listStaffNames->handle($movements->pluck('staff_id')->filter()->values()->all());

        return new CashierSessionData(
            id: $session->id,
            status: $session->status,
            business_date: $session->business_date,
            is_from_previous_day: $session->business_date < $this->clock->today()->toDateString(),
            opening_in_cents: $session->opening_in_cents,
            note: $session->note,
            opened_at: $session->opened_at,
            closed_at: $session->closed_at,
            reopened_at: $session->reopened_at,
            cash_sales_in_cents: $cashSales,
            supplies_in_cents: $totals->supplies_in_cents,
            withdrawals_in_cents: $totals->withdrawals_in_cents,
            expenses_in_cents: $totals->expenses_in_cents,
            advances_in_cents: $totals->advances_in_cents,
            expected_in_cents: $isOpen ? $totals->expected_in_cents : (int) $session->expected_in_cents,
            counted_in_cents: $session->counted_in_cents,
            difference_in_cents: $session->difference_in_cents,
            carry_over_in_cents: $session->carry_over_in_cents,
            closing_note: $session->closing_note,
            movements: $session->movements === null ? null : new DataCollection(CashierMovementData::class, $movements
                ->map(static fn (CashMovementData $movement): CashierMovementData => new CashierMovementData(
                    id: $movement->id,
                    kind: $movement->kind,
                    amount_in_cents: $movement->amount_in_cents,
                    description: $movement->description,
                    staff_id: $movement->staff_id,
                    staff_name: $movement->staff_id === null ? null : ($names[$movement->staff_id] ?? null),
                    occurred_on: $movement->occurred_on,
                    created_at: $movement->created_at,
                ))
                ->values()
                ->all()),
            cash_payments: $withCashSales ? $this->cashPaymentsOf($session->id) : null,
        );
    }

    /**
     * The cash sales of the session, read from the tabs: the cash register keeps no client name (LGPD).
     *
     * @return DataCollection<int, CashPaymentLineData>
     */
    private function cashPaymentsOf(int $sessionId): DataCollection
    {
        return new DataCollection(CashPaymentLineData::class, array_map(
            static fn (CashPaymentData $payment): CashPaymentLineData => new CashPaymentLineData(
                id: $payment->id,
                tab_id: $payment->tab_id,
                client_name: $payment->client_name,
                amount_in_cents: $payment->amount_in_cents,
                paid_at: $payment->paid_at,
            ),
            $this->listCashPayments->handle($sessionId),
        ));
    }
}

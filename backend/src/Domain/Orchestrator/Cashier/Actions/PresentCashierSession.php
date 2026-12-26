<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Support\CashSessionTotals;
use Domain\Orchestrator\Cashier\Data\CashierMovementData;
use Domain\Orchestrator\Cashier\Data\CashierSessionData;
use Domain\Sales\Actions\SummarizeCashPaymentsBySession;
use Domain\Team\Actions\ListStaffNames;
use Domain\Tenant\Context\TenantClock;
use Spatie\LaravelData\DataCollection;

/**
 * A cash session, read with its movements, as the screen shows it. While open, the cash sales and the expected
 * balance are computed now; once closed, they are the recorded ones.
 */
final class PresentCashierSession
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly SummarizeCashPaymentsBySession $summarizeCashPayments,
        private readonly ListStaffNames $listStaffNames,
        private readonly TenantClock $clock,
    ) {}

    public function handle(CashSessionData $session): CashierSessionData
    {
        $this->assertOperator->handle();

        $movements = $session->movements?->toCollection() ?? collect();
        $isOpen = $session->status === CashSessionStatus::Open;
        $cashSales = $isOpen
            ? $this->summarizeCashPayments->handle($session->id)->total_in_cents
            : $session->cash_sales_in_cents;
        $totals = CashSessionTotals::compute(
            $session->opening_in_cents,
            $cashSales,
            $movements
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
            movements: new DataCollection(CashierMovementData::class, $movements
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
        );
    }
}

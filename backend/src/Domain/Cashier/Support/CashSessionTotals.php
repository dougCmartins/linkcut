<?php

declare(strict_types=1);

namespace Domain\Cashier\Support;

use Domain\Cashier\Data\CashSessionTotalsData;
use Domain\Cashier\Enums\CashMovementKind;

/** Pure totals of a cash session (amounts in cents). */
final class CashSessionTotals
{
    /** @param array<string, int> $sumByKind total per CashMovementKind value; a missing kind counts as 0 */
    public static function compute(int $opening, int $cashSales, array $sumByKind): CashSessionTotalsData
    {
        $supplies = $sumByKind[CashMovementKind::Supply->value] ?? 0;
        $withdrawals = $sumByKind[CashMovementKind::Withdrawal->value] ?? 0;
        $expenses = $sumByKind[CashMovementKind::Expense->value] ?? 0;
        $advances = $sumByKind[CashMovementKind::Advance->value] ?? 0;

        return new CashSessionTotalsData(
            supplies_in_cents: $supplies,
            withdrawals_in_cents: $withdrawals,
            expenses_in_cents: $expenses,
            advances_in_cents: $advances,
            expected_in_cents: $opening + $cashSales + $supplies - $withdrawals - $expenses - $advances,
        );
    }
}

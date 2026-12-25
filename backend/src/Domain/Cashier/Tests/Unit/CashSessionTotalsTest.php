<?php

declare(strict_types=1);

namespace Domain\Cashier\Tests\Unit;

use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Support\CashSessionTotals;
use PHPUnit\Framework\TestCase;

final class CashSessionTotalsTest extends TestCase
{
    public function test_expected_adds_and_subtracts_each_kind(): void
    {
        // Arrange
        $sums = [
            CashMovementKind::Supply->value => 3_000,
            CashMovementKind::Withdrawal->value => 700,
            CashMovementKind::Expense->value => 50,
            CashMovementKind::Advance->value => 4,
        ];

        // Act
        $totals = CashSessionTotals::compute(10_000, 20_000, $sums);
        $withMissingKinds = CashSessionTotals::compute(10_000, 0, [CashMovementKind::Expense->value => 50]);

        // Assert
        $this->assertSame([
            'supplies_in_cents' => 3_000,
            'withdrawals_in_cents' => 700,
            'expenses_in_cents' => 50,
            'advances_in_cents' => 4,
            'expected_in_cents' => 32_246,
        ], get_object_vars($totals));
        $this->assertSame([
            'supplies_in_cents' => 0,
            'withdrawals_in_cents' => 0,
            'expenses_in_cents' => 50,
            'advances_in_cents' => 0,
            'expected_in_cents' => 9_950,
        ], get_object_vars($withMissingKinds));
    }

    public function test_expected_may_be_negative(): void
    {
        // Arrange
        $sums = [CashMovementKind::Withdrawal->value => 1_500, CashMovementKind::Advance->value => 500];

        // Act
        $totals = CashSessionTotals::compute(1_000, 200, $sums);

        // Assert
        $this->assertSame(-800, $totals->expected_in_cents);
    }
}

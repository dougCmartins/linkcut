<?php

declare(strict_types=1);

namespace Domain\Finance\Support;

use Domain\Finance\Data\CommissionAdjustmentInputForCalcData;
use Domain\Finance\Data\CommissionAdjustmentLineData;
use Domain\Finance\Data\CommissionCalculationData;
use Domain\Finance\Enums\CommissionAppliesTo;
use Domain\Finance\Enums\CommissionKind;
use Domain\Finance\Enums\CommissionStage;
use Domain\Finance\Models\CommissionAdjustment;

/**
 * Pure commission math in integer cents.
 * Flow: base = price − before; commission = base × percent; amount = commission − after.
 * Only the final amount is rounded (half up). Percent is in tenths (50% = 500).
 */
final class CommissionCalculator
{
    /**
     * Fixed-point scale: one cent = SCALE units. Percent values are tenths (÷1000),
     * applied at most twice (before on price, after on commission), so 10^9 keeps
     * every intermediate value an exact integer.
     */
    private const SCALE = 1_000_000_000;

    private const TENTHS = 1000;

    /**
     * @param  list<CommissionAdjustmentInputForCalcData>  $adjustments
     */
    public function calculate(
        int $priceInCents,
        int $percentTenths,
        array $adjustments,
        int $serviceCostInCents = 0,
    ): CommissionCalculationData {
        $priceScaled = $priceInCents * self::SCALE;

        $beforeLines = [];
        $beforeDeduction = 0;
        foreach ($adjustments as $adj) {
            if ($adj->stage !== CommissionStage::Before) {
                continue;
            }
            $deducted = $this->deduction($adj, $priceScaled, commissionScaled: 0, serviceCostInCents: $serviceCostInCents);
            $beforeDeduction += $deducted;
            $beforeLines[] = $this->line($adj, $deducted);
        }

        $baseScaled = max(0, $priceScaled - $beforeDeduction);
        // Exact: base is a multiple of SCALE / TENTHS, so this division never truncates.
        $commissionScaled = intdiv($baseScaled, self::TENTHS) * $percentTenths;

        $afterLines = [];
        $afterDeduction = 0;
        foreach ($adjustments as $adj) {
            if ($adj->stage !== CommissionStage::After) {
                continue;
            }
            $deducted = $this->deduction($adj, $priceScaled, commissionScaled: $commissionScaled, serviceCostInCents: $serviceCostInCents);
            $afterDeduction += $deducted;
            $afterLines[] = $this->line($adj, $deducted);
        }

        $finalScaled = max(0, $commissionScaled - $afterDeduction);

        return new CommissionCalculationData(
            base_in_cents: $this->toCents($baseScaled),
            percent: $percentTenths,
            amount_in_cents: $this->toCents($finalScaled),
            adjustments: [...$beforeLines, ...$afterLines],
        );
    }

    private function deduction(
        CommissionAdjustmentInputForCalcData $adj,
        int $priceScaled,
        int $commissionScaled,
        int $serviceCostInCents,
    ): int {
        if ($adj->system_key === CommissionAdjustment::SYSTEM_SERVICE_COST) {
            return max(0, $serviceCostInCents) * self::SCALE;
        }

        return match ($adj->kind) {
            CommissionKind::Fixed => $adj->value * self::SCALE,
            CommissionKind::Percent => match ($adj->applies_to) {
                CommissionAppliesTo::Price, CommissionAppliesTo::Appointment => intdiv($priceScaled, self::TENTHS) * $adj->value,
                CommissionAppliesTo::Commission => intdiv($commissionScaled, self::TENTHS) * $adj->value,
            },
        };
    }

    private function line(CommissionAdjustmentInputForCalcData $adj, int $deductedScaled): CommissionAdjustmentLineData
    {
        return new CommissionAdjustmentLineData(
            name: $adj->name,
            stage: $adj->stage->value,
            kind: $adj->kind->value,
            applies_to: $adj->applies_to->value,
            amount_in_cents: $this->toCents($deductedScaled),
        );
    }

    /** Single rounding step, half up (values are never negative here). */
    private function toCents(int $scaled): int
    {
        return intdiv($scaled + intdiv(self::SCALE, 2), self::SCALE);
    }
}

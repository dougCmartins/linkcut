<?php

declare(strict_types=1);

namespace Domain\Cashier\Support;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Models\CashMovement;

final class CashMovementMapper
{
    public static function toData(CashMovement $movement): CashMovementData
    {
        return new CashMovementData(
            id: $movement->id,
            cash_session_id: $movement->cash_session_id,
            kind: $movement->kind,
            amount_in_cents: $movement->amount_in_cents,
            description: $movement->description,
            staff_id: $movement->staff_id,
            one_off_expense_id: $movement->one_off_expense_id,
            occurred_on: $movement->occurred_on->toDateString(),
            created_by: $movement->created_by,
            created_at: $movement->created_at->toIso8601String(),
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Cashier\Support;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Models\CashSession;
use Spatie\LaravelData\DataCollection;

final class CashSessionMapper
{
    /** @param DataCollection<int, CashMovementData>|null $movements */
    public static function toData(CashSession $session, ?DataCollection $movements = null): CashSessionData
    {
        return new CashSessionData(
            id: $session->id,
            status: $session->status,
            business_date: $session->business_date->toDateString(),
            opening_in_cents: $session->opening_in_cents,
            note: $session->note,
            opened_at: $session->opened_at->toIso8601String(),
            opened_by: $session->opened_by,
            closed_at: $session->closed_at?->toIso8601String(),
            closed_by: $session->closed_by,
            cash_sales_in_cents: $session->cash_sales_in_cents,
            expected_in_cents: $session->expected_in_cents,
            counted_in_cents: $session->counted_in_cents,
            difference_in_cents: $session->difference_in_cents,
            carry_over_in_cents: $session->carry_over_in_cents,
            closing_note: $session->closing_note,
            reopened_at: $session->reopened_at?->toIso8601String(),
            reopened_by: $session->reopened_by,
            movements: $movements,
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Finance\Support;

use Domain\Finance\Data\CommissionEntryData;
use Domain\Finance\Models\CommissionEntry;

final class CommissionEntryMapper
{
    public static function toData(CommissionEntry $row): CommissionEntryData
    {
        return new CommissionEntryData(
            id: $row->id,
            booking_request_id: $row->booking_request_id !== null ? (int) $row->booking_request_id : null,
            staff_id: (int) $row->staff_id,
            date: (string) $row->date,
            base_in_cents: (int) $row->base_in_cents,
            percent: (int) $row->percent,
            adjustments: $row->adjustments_json ?? [],
            amount_in_cents: (int) $row->amount_in_cents,
            closing_id: $row->closing_id !== null ? (int) $row->closing_id : null,
            tab_id: $row->tab_id !== null ? (int) $row->tab_id : null,
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffHourOverrideData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Models\StaffHourOverride;
use Spatie\LaravelData\DataCollection;

/** The hours overrides of one barber whose period touches [from, to] (Y-m-d, both inclusive), in one query. */
final class ListStaffHourOverridesInRange
{
    /** @return DataCollection<int, StaffHourOverrideData> */
    public function handle(StaffIdData $staff, string $from, string $to): DataCollection
    {
        $overrides = StaffHourOverride::query()
            ->where('staff_id', $staff->id)
            ->where('starts_on', '<=', $to)
            ->where('ends_on', '>=', $from)
            ->orderBy('starts_on')
            ->get()
            ->map(fn (StaffHourOverride $override): StaffHourOverrideData => new StaffHourOverrideData(
                id: $override->id,
                staff_id: $override->staff_id,
                starts_on: substr((string) $override->starts_on, 0, 10),
                ends_on: substr((string) $override->ends_on, 0, 10),
                is_open: $override->is_open,
                opens_at: $override->opens_at,
                closes_at: $override->closes_at,
                break_starts_at: $override->break_starts_at,
                break_ends_at: $override->break_ends_at,
                note: $override->note,
            ));

        return StaffHourOverrideData::collect($overrides, DataCollection::class);
    }
}

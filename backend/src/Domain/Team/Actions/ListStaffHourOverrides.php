<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffHourOverrideData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Models\StaffHourOverride;
use Spatie\LaravelData\DataCollection;

/** Every hours override of one barber, by start date (one query). */
final class ListStaffHourOverrides
{
    /** @return DataCollection<int, StaffHourOverrideData> */
    public function handle(StaffIdData $data): DataCollection
    {
        $overrides = StaffHourOverride::query()
            ->where('staff_id', $data->id)
            ->orderBy('starts_on')
            ->orderBy('id')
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

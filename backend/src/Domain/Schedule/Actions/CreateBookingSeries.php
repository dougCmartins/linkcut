<?php

declare(strict_types=1);

namespace Domain\Schedule\Actions;

use Domain\Schedule\Data\NewBookingSeriesData;
use Domain\Schedule\Models\BookingSeries;

/** Saves the group of a recurring booking (its occurrences point to it by `series_id`). Called inside the caller's transaction. */
final class CreateBookingSeries
{
    /** @return int the series id */
    public function handle(NewBookingSeriesData $data): int
    {
        $series = BookingSeries::query()->create([
            'staff_id' => $data->staff_id,
            'client_id' => $data->client_id,
            'created_by_user_id' => $data->created_by_user_id,
            'periodicity' => $data->periodicity,
            'occurrences' => $data->occurrences,
            'starts_on' => $data->starts_on,
        ]);

        return (int) $series->id;
    }
}

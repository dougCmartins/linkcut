<?php

declare(strict_types=1);

namespace Domain\Schedule\Actions;

use Domain\Schedule\Models\BookingSeries;

/** Saves the group of a recurring booking (its occurrences point to it by `series_id`). Called inside the caller's transaction. */
final class CreateBookingSeries
{
    /** @return int the series id */
    public function handle(int $staffId, ?int $clientId, ?int $createdByUserId, string $periodicity, int $occurrences, string $startsOn): int
    {
        $series = BookingSeries::query()->create([
            'staff_id' => $staffId,
            'client_id' => $clientId,
            'created_by_user_id' => $createdByUserId,
            'periodicity' => $periodicity,
            'occurrences' => $occurrences,
            'starts_on' => $startsOn,
        ]);

        return (int) $series->id;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Schedule\Data;

use Spatie\LaravelData\Data;

/** The group of a recurring booking to save (its occurrences are saved apart, with its id as `series_id`). */
final class NewBookingSeriesData extends Data
{
    public function __construct(
        public readonly int $staff_id,
        public readonly ?int $client_id,
        public readonly ?int $created_by_user_id,
        /** weekly or biweekly */
        public readonly string $periodicity,
        public readonly int $occurrences,
        /** The first occurrence, "Y-m-d". */
        public readonly string $starts_on,
    ) {}
}

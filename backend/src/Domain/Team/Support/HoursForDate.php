<?php

declare(strict_types=1);

namespace Domain\Team\Support;

use Carbon\CarbonImmutable;
use Domain\Team\Data\StaffBusinessHourData;
use Domain\Team\Data\StaffHourOverrideData;

/**
 * The hours of a barber on one date: the override whose period covers it, else the weekly row of its weekday.
 * Pure (no query). An override comes back with the weekday of the date and its break, so `breakRanges()` still applies.
 */
final class HoursForDate
{
    /** Placeholder times of a closed override (the slot rule ignores them when `is_open` is false). */
    private const CLOSED_TIME = '00:00';

    /**
     * @param  iterable<StaffBusinessHourData>  $weekly
     * @param  iterable<StaffHourOverrideData>  $overrides
     */
    public static function resolve(iterable $weekly, iterable $overrides, string $date): ?StaffBusinessHourData
    {
        $weekday = CarbonImmutable::createFromFormat('!Y-m-d', $date)->dayOfWeek;

        foreach ($overrides as $override) {
            if ($override->starts_on <= $date && $date <= $override->ends_on) {
                return new StaffBusinessHourData(
                    weekday: $weekday,
                    is_open: $override->is_open,
                    opens_at: $override->opens_at ?? self::CLOSED_TIME,
                    closes_at: $override->closes_at ?? self::CLOSED_TIME,
                    break_starts_at: $override->is_open ? $override->break_starts_at : null,
                    break_ends_at: $override->is_open ? $override->break_ends_at : null,
                );
            }
        }

        foreach ($weekly as $hours) {
            if ($hours->weekday === $weekday) {
                return $hours;
            }
        }

        return null;
    }
}

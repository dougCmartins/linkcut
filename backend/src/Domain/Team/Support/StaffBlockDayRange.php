<?php

declare(strict_types=1);

namespace Domain\Team\Support;

use Carbon\CarbonImmutable;
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Models\StaffTimeBlock;

/**
 * The busy [starts_at, ends_at) range ("H:i") of one block on one calendar day, or null when it does not touch the day.
 * Pure (no query): shared by the public availability (one barber) and the agenda grid (a batch of barbers).
 */
final class StaffBlockDayRange
{
    /** @return array{0: string, 1: string}|null */
    public static function of(StaffTimeBlock $block, CarbonImmutable $day): ?array
    {
        if ($block->recurrence === StaffTimeBlockRecurrence::Weekly) {
            return self::weeklyRange($block, $day);
        }

        $dayStart = $day->startOfDay();
        $dayEnd = $day->endOfDay();
        if ($block->ends_at->lte($dayStart) || $block->starts_at->gt($dayEnd)) {
            return null;
        }
        $start = $block->starts_at->greaterThan($dayStart) ? $block->starts_at : $dayStart;
        $end = $block->ends_at->lessThan($dayEnd) ? $block->ends_at : $dayEnd;

        return [$start->format('H:i'), $end->format('H:i')];
    }

    /** @return array{0: string, 1: string}|null */
    private static function weeklyRange(StaffTimeBlock $block, CarbonImmutable $day): ?array
    {
        if (! in_array($day->dayOfWeek, $block->weekdays ?? [], true)) {
            return null;
        }
        if ($day->toDateString() < $block->starts_at->toDateString()) {
            return null;
        }
        // When starts_at and ends_at fall on different calendar days, ends_at dates the last occurrence.
        $openEnded = $block->starts_at->toDateString() === $block->ends_at->toDateString();
        if (! $openEnded && $day->toDateString() > $block->ends_at->toDateString()) {
            return null;
        }

        return [$block->starts_at->format('H:i'), $block->ends_at->format('H:i')];
    }
}

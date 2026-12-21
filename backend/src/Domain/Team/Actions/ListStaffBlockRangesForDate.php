<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Carbon\CarbonImmutable;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Team\Support\StaffBlockDayRange;

/**
 * Busy [starts_at, ends_at) time strings ("H:i") for one staff on one calendar day.
 *
 * @return list<array{0: string, 1: string}>
 */
final class ListStaffBlockRangesForDate
{
    public function handle(StaffIdData $staff, string $date): array
    {
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        if (! $day) {
            return [];
        }

        $ranges = [];

        $blocks = StaffTimeBlock::query()->where('staff_id', $staff->id)->get();
        foreach ($blocks as $block) {
            $range = StaffBlockDayRange::of($block, $day);
            if ($range !== null) {
                $ranges[] = $range;
            }
        }

        return $ranges;
    }
}

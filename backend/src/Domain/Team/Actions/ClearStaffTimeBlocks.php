<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Carbon\CarbonImmutable;
use Domain\Team\Data\ClearStaffTimeBlocksData;
use Domain\Team\Data\ClearStaffTimeBlocksResultData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffTimeBlock;

/** Removes the one-off blocks of a staff that sit entirely inside the period; weekly blocks are never deleted, only counted. */
final class ClearStaffTimeBlocks
{
    public function handle(StaffIdData $staff, ClearStaffTimeBlocksData $data): ClearStaffTimeBlocksResultData
    {
        Staff::query()->whereKey($staff->id)->first() ?? throw new StaffNotFoundException;

        $from = CarbonImmutable::createFromFormat('Y-m-d H:i', $data->starts_at);
        $to = CarbonImmutable::createFromFormat('Y-m-d H:i', $data->ends_at);

        $inside = fn () => StaffTimeBlock::query()
            ->where('staff_id', $staff->id)
            ->where('starts_at', '>=', $from)
            ->where('ends_at', '<=', $to);

        $recurring = $inside()->where('recurrence', StaffTimeBlockRecurrence::Weekly)->count();
        $removed = $inside()->where(fn ($query) => $query->whereNull('recurrence')->orWhere('recurrence', '!=', StaffTimeBlockRecurrence::Weekly))->delete();

        return new ClearStaffTimeBlocksResultData(removed: $removed, recurring_untouched: $recurring);
    }
}

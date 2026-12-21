<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Carbon\CarbonImmutable;
use Domain\Team\Data\StaffBusinessHourData;
use Domain\Team\Data\StaffDayBlockData;
use Domain\Team\Data\StaffDayScheduleData;
use Domain\Team\Data\StaffHourOverrideData;
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Models\StaffBusinessHour;
use Domain\Team\Models\StaffHourOverride;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Team\Support\HoursForDate;
use Domain\Team\Support\StaffBlockDayRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\DataCollection;

/**
 * The hours and the blocks of many barbers on one date, in 3 queries whatever the number of barbers.
 * Same rules as the public availability: hours by HoursForDate (override wins), blocks by StaffBlockDayRange.
 * One entry per requested id, in the given order; an id the unit does not know comes with no hours and no blocks.
 */
final class ListStaffDaySchedules
{
    /**
     * @param  list<int>  $staffIds
     * @return DataCollection<int, StaffDayScheduleData>
     */
    public function handle(array $staffIds, string $date): DataCollection
    {
        $staffIds = array_values(array_unique(array_map('intval', $staffIds)));
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        if ($staffIds === [] || ! $day) {
            return StaffDayScheduleData::collect([], DataCollection::class);
        }

        $weekly = $this->weeklyHours($staffIds);
        $overrides = $this->overrides($staffIds, $date);
        $blocks = $this->blocks($staffIds, $day);

        $schedules = array_map(fn (int $staffId): StaffDayScheduleData => new StaffDayScheduleData(
            staff_id: $staffId,
            hours: HoursForDate::resolve($weekly->get($staffId, []), $overrides->get($staffId, []), $date),
            blocks: StaffDayBlockData::collect($this->dayBlocks($blocks->get($staffId, collect()), $day), DataCollection::class),
        ), $staffIds);

        return StaffDayScheduleData::collect($schedules, DataCollection::class);
    }

    /**
     * @param  list<int>  $staffIds
     * @return Collection<int, list<StaffBusinessHourData>>
     */
    private function weeklyHours(array $staffIds): Collection
    {
        return StaffBusinessHour::query()
            ->whereIn('staff_id', $staffIds)
            ->orderBy('weekday')
            ->get()
            ->groupBy('staff_id')
            ->map(fn (Collection $rows): array => $rows->map(fn (StaffBusinessHour $hour): StaffBusinessHourData => new StaffBusinessHourData(
                weekday: $hour->weekday,
                is_open: $hour->is_open,
                opens_at: substr((string) $hour->opens_at, 0, 5),
                closes_at: substr((string) $hour->closes_at, 0, 5),
                break_starts_at: $hour->break_starts_at !== null ? substr((string) $hour->break_starts_at, 0, 5) : null,
                break_ends_at: $hour->break_ends_at !== null ? substr((string) $hour->break_ends_at, 0, 5) : null,
            ))->all());
    }

    /**
     * The overrides whose period covers the date (same filter and order as ListStaffHourOverridesInRange).
     *
     * @param  list<int>  $staffIds
     * @return Collection<int, list<StaffHourOverrideData>>
     */
    private function overrides(array $staffIds, string $date): Collection
    {
        return StaffHourOverride::query()
            ->whereIn('staff_id', $staffIds)
            ->where('starts_on', '<=', $date)
            ->where('ends_on', '>=', $date)
            ->orderBy('starts_on')
            ->get()
            ->groupBy('staff_id')
            ->map(fn (Collection $rows): array => $rows->map(fn (StaffHourOverride $override): StaffHourOverrideData => new StaffHourOverrideData(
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
            ))->all());
    }

    /**
     * Weekly blocks and the one-off blocks that may touch the day (a superset; StaffBlockDayRange decides).
     *
     * @param  list<int>  $staffIds
     * @return Collection<int, Collection<int, StaffTimeBlock>>
     */
    private function blocks(array $staffIds, CarbonImmutable $day): Collection
    {
        $dayStart = $day->startOfDay()->format('Y-m-d H:i:s');
        $nextDayStart = $day->addDay()->startOfDay()->format('Y-m-d H:i:s');

        return StaffTimeBlock::query()
            ->whereIn('staff_id', $staffIds)
            ->where(fn (Builder $query) => $query
                ->where('recurrence', StaffTimeBlockRecurrence::Weekly->value)
                ->orWhere(fn (Builder $oneOff) => $oneOff
                    ->where('starts_at', '<', $nextDayStart)
                    ->where('ends_at', '>=', $dayStart)))
            ->orderBy('id')
            ->get()
            ->groupBy('staff_id');
    }

    /**
     * @param  Collection<int, StaffTimeBlock>  $blocks
     * @return list<StaffDayBlockData>
     */
    private function dayBlocks(Collection $blocks, CarbonImmutable $day): array
    {
        $dayBlocks = [];
        foreach ($blocks as $block) {
            $range = StaffBlockDayRange::of($block, $day);
            if ($range === null) {
                continue;
            }
            $recurring = $block->recurrence === StaffTimeBlockRecurrence::Weekly;
            $dayBlocks[] = new StaffDayBlockData(
                id: $block->id,
                starts_at: $range[0],
                ends_at: $range[1],
                note: $block->note,
                recurring: $recurring,
                multi_day: ! $recurring && $block->starts_at->toDateString() !== $block->ends_at->toDateString(),
            );
        }
        usort($dayBlocks, fn (StaffDayBlockData $a, StaffDayBlockData $b): int => [$a->starts_at, $a->id] <=> [$b->starts_at, $b->id]);

        return $dayBlocks;
    }
}

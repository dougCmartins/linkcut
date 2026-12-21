<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** The hours (null when the barber has no row for the day) and the blocks of one barber on one date. */
final class StaffDayScheduleData extends Data
{
    /** @param DataCollection<int, StaffDayBlockData> $blocks */
    public function __construct(
        public readonly int $staff_id,
        public readonly ?StaffBusinessHourData $hours,
        #[DataCollectionOf(StaffDayBlockData::class)]
        public readonly DataCollection $blocks,
    ) {}
}

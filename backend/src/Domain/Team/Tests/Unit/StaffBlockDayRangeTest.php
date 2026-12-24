<?php

declare(strict_types=1);

namespace Domain\Team\Tests\Unit;

use Carbon\CarbonImmutable;
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Team\Support\StaffBlockDayRange;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The block range of one day (no query; the app only boots for the model casts). 2026-10-21 is a Wednesday. */
final class StaffBlockDayRangeTest extends TestCase
{
    /** @return array<string, array{0: string, 1: string, 2: list<int>|null, 3: string, 4: array{0: string, 1: string}|null}> */
    public static function cases(): array
    {
        return [
            'one-off inside the day' => ['2026-10-21 09:00', '2026-10-21 10:30', null, '2026-10-21', ['09:00', '10:30']],
            'one-off of another day' => ['2026-10-22 09:00', '2026-10-22 10:00', null, '2026-10-21', null],
            'one-off ending at the day start' => ['2026-10-20 22:00', '2026-10-21 00:00', null, '2026-10-21', null],
            'one-off crossing midnight, first day' => ['2026-10-21 22:00', '2026-10-22 02:00', null, '2026-10-21', ['22:00', '23:59']],
            'one-off crossing midnight, second day' => ['2026-10-21 22:00', '2026-10-22 02:00', null, '2026-10-22', ['00:00', '02:00']],
            'one-off of several days, middle day' => ['2026-10-20 15:00', '2026-10-23 12:00', null, '2026-10-21', ['00:00', '23:59']],
            'weekly on its weekday' => ['2026-10-14 15:00', '2026-10-14 16:00', [3], '2026-10-21', ['15:00', '16:00']],
            'weekly on another weekday' => ['2026-10-14 15:00', '2026-10-14 16:00', [1, 5], '2026-10-21', null],
            'weekly before its start' => ['2026-10-28 15:00', '2026-10-28 16:00', [3], '2026-10-21', null],
            'weekly on its last occurrence' => ['2026-10-14 15:00', '2026-10-21 16:00', [3], '2026-10-21', ['15:00', '16:00']],
            'weekly after its last occurrence' => ['2026-10-07 15:00', '2026-10-14 16:00', [3], '2026-10-21', null],
        ];
    }

    /**
     * @param  list<int>|null  $weekdays
     * @param  array{0: string, 1: string}|null  $expected
     */
    #[DataProvider('cases')]
    public function test_the_range_of_the_block_on_the_day(string $startsAt, string $endsAt, ?array $weekdays, string $date, ?array $expected): void
    {
        // Arrange
        $block = new StaffTimeBlock([
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'recurrence' => $weekdays !== null ? StaffTimeBlockRecurrence::Weekly : null,
            'weekdays' => $weekdays,
        ]);
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date);

        // Act
        $range = StaffBlockDayRange::of($block, $day);

        // Assert
        $this->assertSame($expected, $range);
    }
}

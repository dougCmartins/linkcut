<?php

declare(strict_types=1);

namespace Domain\Team\Tests\Unit;

use Domain\Team\Data\StaffBusinessHourData;
use Domain\Team\Data\StaffHourOverrideData;
use Domain\Team\Support\HoursForDate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** 2026-10-20 is a Tuesday (weekday 2); the override covers Tuesday 20 to Thursday 22. */
final class HoursForDateTest extends TestCase
{
    /** @return list<StaffBusinessHourData> Mon–Sat 09–19 with a 12–13 break, Sun closed */
    private function weekly(): array
    {
        $rows = [new StaffBusinessHourData(weekday: 0, is_open: false, opens_at: '09:00', closes_at: '19:00')];
        foreach (range(1, 6) as $weekday) {
            $rows[] = new StaffBusinessHourData(
                weekday: $weekday,
                is_open: true,
                opens_at: '09:00',
                closes_at: '19:00',
                break_starts_at: '12:00',
                break_ends_at: '13:00',
            );
        }

        return $rows;
    }

    private function override(bool $isOpen = true): StaffHourOverrideData
    {
        return new StaffHourOverrideData(
            id: 1,
            staff_id: 7,
            starts_on: '2026-10-20',
            ends_on: '2026-10-22',
            is_open: $isOpen,
            opens_at: $isOpen ? '10:00' : null,
            closes_at: $isOpen ? '16:00' : null,
            break_starts_at: $isOpen ? '13:00' : null,
            break_ends_at: $isOpen ? '14:00' : null,
            note: null,
        );
    }

    /** @return array<string, array{0: string, 1: int}> */
    public static function insideThePeriod(): array
    {
        return [
            'first day' => ['2026-10-20', 2],
            'middle day' => ['2026-10-21', 3],
            'last day' => ['2026-10-22', 4],
        ];
    }

    #[DataProvider('insideThePeriod')]
    public function test_the_override_wins_inside_the_period(string $date, int $weekday): void
    {
        // Arrange
        $weekly = $this->weekly();

        // Act
        $hours = HoursForDate::resolve($weekly, [$this->override()], $date);

        // Assert
        $this->assertNotNull($hours);
        $this->assertSame([$weekday, true, '10:00', '16:00'], [$hours->weekday, $hours->is_open, $hours->opens_at, $hours->closes_at]);
        $this->assertSame([['13:00', '14:00']], $hours->breakRanges());
    }

    /** @return array<string, array{0: string, 1: int}> */
    public static function outsideThePeriod(): array
    {
        return [
            'day before' => ['2026-10-19', 1],
            'day after' => ['2026-10-23', 5],
        ];
    }

    #[DataProvider('outsideThePeriod')]
    public function test_the_weekly_hours_hold_outside_the_period(string $date, int $weekday): void
    {
        // Arrange
        $weekly = $this->weekly();

        // Act
        $hours = HoursForDate::resolve($weekly, [$this->override()], $date);

        // Assert
        $this->assertSame($weekly[$weekday], $hours);
        $this->assertSame([['12:00', '13:00']], $hours->breakRanges());
    }

    public function test_a_closed_override_closes_the_day_without_a_break(): void
    {
        // Arrange
        $weekly = $this->weekly();

        // Act
        $hours = HoursForDate::resolve($weekly, [$this->override(isOpen: false)], '2026-10-21');

        // Assert
        $this->assertNotNull($hours);
        $this->assertSame(3, $hours->weekday);
        $this->assertFalse($hours->is_open);
        $this->assertSame([], $hours->breakRanges());
    }

    public function test_an_override_opens_a_day_the_weekly_hours_close(): void
    {
        // Arrange (Sunday 2026-10-25)
        $override = new StaffHourOverrideData(
            id: 2, staff_id: 7, starts_on: '2026-10-25', ends_on: '2026-10-25', is_open: true,
            opens_at: '09:00', closes_at: '12:00', break_starts_at: null, break_ends_at: null, note: null,
        );

        // Act
        $hours = HoursForDate::resolve($this->weekly(), [$override], '2026-10-25');

        // Assert
        $this->assertSame([0, true, '09:00', '12:00'], [$hours?->weekday, $hours?->is_open, $hours?->opens_at, $hours?->closes_at]);
        $this->assertSame([], $hours->breakRanges());
    }

    public function test_no_weekly_row_and_no_override_gives_null(): void
    {
        // Arrange
        $weekly = [];

        // Act
        $hours = HoursForDate::resolve($weekly, [], '2026-10-21');

        // Assert
        $this->assertNull($hours);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Team\Tests\Feature;

use Closure;
use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Actions\ListStaffBlockRangesForDate;
use Domain\Team\Actions\ListStaffBusinessHours;
use Domain\Team\Actions\ListStaffDaySchedules;
use Domain\Team\Actions\ListStaffHourOverridesInRange;
use Domain\Team\Data\StaffDayBlockData;
use Domain\Team\Data\StaffDayScheduleData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Models\StaffBusinessHour;
use Domain\Team\Models\StaffHourOverride;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Team\Support\HoursForDate;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The agenda grid batch read (docs/planos/agenda-em-grade T2): hours of the day (override wins) and blocks of the day.
 * The owner staff works Mon–Fri 09–19 and Sat 09–14, Sun closed. 2026-10-21 is a Wednesday (weekday 3).
 */
final class ListStaffDaySchedulesTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const WEDNESDAY = '2026-10-21';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
    }

    public function test_weekly_block_is_expanded_for_the_requested_day(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $block = $this->block($owner, $staffId, '2026-10-14 15:00', '2026-10-14 16:00', weekdays: [3], note: 'Academia');

        // Act
        $schedule = $this->scheduleOf($owner, $staffId, self::WEDNESDAY);

        // Assert
        $this->assertSame(
            [['id' => $block->id, 'starts_at' => '15:00', 'ends_at' => '16:00', 'note' => 'Academia', 'recurring' => true, 'multi_day' => false]],
            $schedule->blocks->toArray(),
        );
    }

    public function test_one_off_block_of_another_day_is_ignored(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->block($owner, $staffId, '2026-10-22 10:00', '2026-10-22 11:00');
        $this->block($owner, $staffId, '2026-10-20 10:00', '2026-10-21 00:00');

        // Act
        $schedule = $this->scheduleOf($owner, $staffId, self::WEDNESDAY);

        // Assert
        $this->assertCount(0, $schedule->blocks);
    }

    public function test_break_is_returned(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->inTenant($owner, fn () => StaffBusinessHour::query()->where('staff_id', $staffId)->where('weekday', 3)
            ->update(['break_starts_at' => '12:00', 'break_ends_at' => '13:00']));

        // Act
        $schedule = $this->scheduleOf($owner, $staffId, self::WEDNESDAY);

        // Assert
        $this->assertNotNull($schedule->hours);
        $this->assertTrue($schedule->hours->is_open);
        $this->assertSame(['12:00', '13:00'], [$schedule->hours->break_starts_at, $schedule->hours->break_ends_at]);
    }

    public function test_never_returns_another_tenant_data(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $other = $this->barbershop('outra');
        $otherStaffId = $this->ownerStaffId($other);
        $this->block($other, $otherStaffId, '2026-10-21 10:00', '2026-10-21 11:00');
        $this->block($other, $otherStaffId, '2026-10-14 15:00', '2026-10-14 16:00', weekdays: [3]);
        $this->override($other, $otherStaffId, '2026-10-21', '2026-10-21', ['opens_at' => '10:00', 'closes_at' => '12:00']);

        // Act
        $schedules = $this->inTenant($owner, fn () => app(ListStaffDaySchedules::class)->handle([$otherStaffId], self::WEDNESDAY));

        // Assert
        $this->assertCount(1, $schedules);
        $this->assertSame($otherStaffId, $schedules[0]->staff_id);
        $this->assertNull($schedules[0]->hours);
        $this->assertCount(0, $schedules[0]->blocks);
    }

    /** @return array<string, array{0: string, 1: array{0: bool, 1: string, 2: string, 3: ?string, 4: ?string}|null}> */
    public static function overrideCases(): array
    {
        return [
            'first day of an open period' => ['2026-10-24', [true, '10:00', '16:00', '13:00', '14:00']],
            'last day opens a day the week closes' => ['2026-10-25', [true, '10:00', '16:00', '13:00', '14:00']],
            'closed period closes a day the week opens' => ['2026-10-21', [false, '00:00', '00:00', null, null]],
            'outside the periods the weekly row holds' => ['2026-10-23', [true, '09:00', '19:00', null, null]],
            'no weekly row and no override is closed' => ['2026-10-26', null],
        ];
    }

    /** @param array{0: bool, 1: string, 2: string, 3: ?string, 4: ?string}|null $expected */
    #[DataProvider('overrideCases')]
    public function test_hour_override_wins_over_the_weekly_row(string $date, ?array $expected): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->override($owner, $staffId, '2026-10-24', '2026-10-25', [
            'opens_at' => '10:00', 'closes_at' => '16:00', 'break_starts_at' => '13:00', 'break_ends_at' => '14:00',
        ]);
        $this->override($owner, $staffId, '2026-10-21', '2026-10-22', ['is_open' => false]);
        $this->inTenant($owner, fn () => StaffBusinessHour::query()->where('staff_id', $staffId)->where('weekday', 1)->delete());

        // Act
        $hours = $this->scheduleOf($owner, $staffId, $date)->hours;

        // Assert
        $this->assertSame(
            $expected,
            $hours === null ? null : [$hours->is_open, $hours->opens_at, $hours->closes_at, $hours->break_starts_at, $hours->break_ends_at],
        );
    }

    public function test_block_edges(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $weekly = $this->block($owner, $staffId, '2026-10-21 10:00', '2026-10-28 11:00', weekdays: [3]);
        $overnight = $this->block($owner, $staffId, '2026-10-21 22:00', '2026-10-22 02:00');
        $severalDays = $this->block($owner, $staffId, '2026-10-29 15:00', '2026-10-31 12:00');
        $insideTheDay = $this->block($owner, $staffId, '2026-10-21 16:00', '2026-10-21 17:00');
        $read = fn (string $date): array => array_map(
            fn (StaffDayBlockData $block): array => [$block->id, $block->starts_at, $block->ends_at, $block->multi_day],
            $this->scheduleOf($owner, $staffId, $date)->blocks->all(),
        );

        // Act
        $days = [
            'before the weekly start' => $read('2026-10-14'),
            'first weekly day' => $read(self::WEDNESDAY),
            'midnight crossed' => $read('2026-10-22'),
            'last weekly day' => $read('2026-10-28'),
            'middle of several days' => $read('2026-10-30'),
            'after the last weekly day' => $read('2026-11-04'),
        ];

        // Assert
        $this->assertSame([
            'before the weekly start' => [],
            'first weekly day' => [
                [$weekly->id, '10:00', '11:00', false],
                [$insideTheDay->id, '16:00', '17:00', false],
                [$overnight->id, '22:00', '23:59', true],
            ],
            'midnight crossed' => [[$overnight->id, '00:00', '02:00', true]],
            'last weekly day' => [[$weekly->id, '10:00', '11:00', false]],
            'middle of several days' => [[$severalDays->id, '00:00', '23:59', true]],
            'after the last weekly day' => [],
        ], $days);
    }

    public function test_matches_the_single_staff_rules(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->override($owner, $staffId, '2026-10-20', '2026-10-22', [
            'opens_at' => '10:00', 'closes_at' => '18:00', 'break_starts_at' => '12:30', 'break_ends_at' => '13:30',
        ]);
        $this->block($owner, $staffId, '2026-10-14 15:00', '2026-10-14 16:00', weekdays: [3]);
        $this->block($owner, $staffId, '2026-10-21 09:00', '2026-10-21 10:30');
        $this->block($owner, $staffId, '2026-10-20 20:00', '2026-10-21 08:00');
        $staff = new StaffIdData(id: $staffId);

        // Act
        $batch = $this->scheduleOf($owner, $staffId, self::WEDNESDAY);
        [$hours, $ranges] = $this->inTenant($owner, fn (): array => [
            HoursForDate::resolve(
                app(ListStaffBusinessHours::class)->handle($staff),
                app(ListStaffHourOverridesInRange::class)->handle($staff, self::WEDNESDAY, self::WEDNESDAY),
                self::WEDNESDAY,
            ),
            app(ListStaffBlockRangesForDate::class)->handle($staff, self::WEDNESDAY),
        ]);

        // Assert
        $this->assertEquals($hours, $batch->hours);
        $batchRanges = array_map(fn (StaffDayBlockData $block): array => [$block->starts_at, $block->ends_at], $batch->blocks->all());
        sort($ranges);
        sort($batchRanges);
        $this->assertCount(3, $batchRanges);
        $this->assertSame($ranges, $batchRanges);
    }

    /** @return array<string, array{0: int, 1: int}> */
    public static function batchSizes(): array
    {
        return [
            'one barber, no override' => [1, 0],
            'five barbers, no override' => [5, 0],
            'one barber, five overrides' => [1, 5],
            'five barbers, five overrides' => [5, 5],
        ];
    }

    #[DataProvider('batchSizes')]
    public function test_takes_three_queries_whatever_the_staff_count(int $staffCount, int $overrideCount): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffIds = [$this->ownerStaffId($owner)];
        while (count($staffIds) < $staffCount) {
            $staffIds[] = $this->barberStaff($owner)[1];
        }
        foreach ($staffIds as $staffId) {
            $this->block($owner, $staffId, '2026-10-21 10:00', '2026-10-21 11:00');
            $this->block($owner, $staffId, '2026-10-14 15:00', '2026-10-14 16:00', weekdays: [3]);
        }
        for ($index = 0; $index < $overrideCount; $index++) {
            $this->override($owner, $staffIds[$index % $staffCount], '2026-10-2'.$index, '2026-10-2'.$index, ['opens_at' => '10:00', 'closes_at' => '12:00']);
        }

        // Act
        DB::flushQueryLog();
        DB::enableQueryLog();
        $schedules = $this->inTenant($owner, fn () => app(ListStaffDaySchedules::class)->handle($staffIds, self::WEDNESDAY));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Assert
        $this->assertCount(3, $queries);
        $this->assertCount($staffCount, $schedules);
        $this->assertSame($staffIds, array_map(fn (StaffDayScheduleData $schedule): int => $schedule->staff_id, $schedules->all()));
    }

    private function scheduleOf(User $owner, int $staffId, string $date): StaffDayScheduleData
    {
        return $this->inTenant($owner, fn () => app(ListStaffDaySchedules::class)->handle([$staffId], $date))[0];
    }

    /** @param list<int>|null $weekdays a weekly block when given */
    private function block(User $owner, int $staffId, string $startsAt, string $endsAt, ?array $weekdays = null, ?string $note = null): StaffTimeBlock
    {
        return $this->inTenant($owner, fn (): StaffTimeBlock => StaffTimeBlock::query()->create([
            'staff_id' => $staffId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'recurrence' => $weekdays !== null ? StaffTimeBlockRecurrence::Weekly : null,
            'weekdays' => $weekdays,
            'note' => $note,
        ]));
    }

    /** @param array<string, mixed> $attributes */
    private function override(User $owner, int $staffId, string $startsOn, string $endsOn, array $attributes): void
    {
        $this->inTenant($owner, fn () => StaffHourOverride::query()->create([
            'staff_id' => $staffId,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'is_open' => true,
            ...$attributes,
        ]));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function inTenant(User $owner, Closure $callback): mixed
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, $callback);
    }
}

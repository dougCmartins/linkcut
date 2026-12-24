<?php

declare(strict_types=1);

namespace Domain\Schedule\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Actions\ListBookingRequestsForDate;
use Domain\Schedule\Data\AgendaScopeData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The agenda grid read of bookings (docs/planos/agenda-em-grade T2b). */
final class ListBookingRequestsForDateTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const DAY = '2026-10-20';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
    }

    public function test_lists_every_status_but_rejected(): void
    {
        // Arrange
        $owner = $this->barbershop();
        foreach (BookingStatus::cases() as $index => $status) {
            $this->bookingRequest($owner, self::DAY, sprintf('%02d:00', 9 + $index), $status);
        }

        // Act
        $requests = $this->read($owner, AgendaScopeData::wholeUnit());

        // Assert
        $statuses = array_column($requests, 'status');
        $this->assertContains('pending', $statuses);
        $this->assertContains('confirmed', $statuses);
        $this->assertContains('completed', $statuses);
        $this->assertContains('cancelled', $statuses);
        $this->assertNotContains('rejected', $statuses);
        $this->assertCount(count(BookingStatus::cases()) - 1, $requests);
    }

    public function test_follows_the_agenda_scope(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffA] = $this->barberStaff($owner);
        [, $staffB] = $this->barberStaff($owner);
        $this->bookingRequest($owner, self::DAY, '10:00', attributes: ['staff_id' => $staffA]);
        $this->bookingRequest($owner, self::DAY, '11:00', attributes: ['staff_id' => $staffB]);

        // Act
        $ofStaff = $this->read($owner, AgendaScopeData::ofStaff($staffA));
        $wholeUnit = $this->read($owner, AgendaScopeData::wholeUnit());
        $none = $this->read($owner, AgendaScopeData::none());

        // Assert
        $this->assertSame([$staffA], array_column($ofStaff, 'staff_id'));
        $this->assertCount(2, $wholeUnit);
        $this->assertSame([], $none);
    }

    public function test_only_the_requested_day_in_time_order(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, self::DAY, '15:00');
        $this->bookingRequest($owner, self::DAY, '09:30');
        $this->bookingRequest($owner, '2026-10-21', '08:00');
        $this->bookingRequest($owner, '2026-10-19', '08:00');

        // Act
        $requests = $this->read($owner, AgendaScopeData::wholeUnit());

        // Assert
        $this->assertSame(['09:30', '15:00'], array_column($requests, 'starts_at'));
        $this->assertSame([self::DAY, self::DAY], array_column($requests, 'date'));
    }

    public function test_never_returns_another_tenant_data(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('navalha');
        $this->bookingRequest($owner, self::DAY, '10:00');
        $this->bookingRequest($other, self::DAY, '12:00');

        // Act
        $requests = $this->read($owner, AgendaScopeData::wholeUnit());

        // Assert
        $this->assertSame(['10:00'], array_column($requests, 'starts_at'));
    }

    public function test_takes_one_query_whatever_the_staff_count(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, self::DAY, '09:00');
        $forOne = $this->countQueries(fn () => $this->read($owner, AgendaScopeData::wholeUnit()));
        foreach (range(1, 4) as $index) {
            [, $staffId] = $this->barberStaff($owner);
            $this->bookingRequest($owner, self::DAY, sprintf('%02d:00', 10 + $index), attributes: ['staff_id' => $staffId]);
        }

        // Act
        $forFive = $this->countQueries(fn () => $this->read($owner, AgendaScopeData::wholeUnit()));

        // Assert
        $this->assertSame(1, $forOne);
        $this->assertSame(1, $forFive);
    }

    /** @return list<array<string, mixed>> */
    private function read(User $owner, AgendaScopeData $scope): array
    {
        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn () => app(ListBookingRequestsForDate::class)->handle(self::DAY, $scope)->toArray(),
        );
    }

    private function countQueries(callable $callback): int
    {
        $count = 0;
        DB::listen(function () use (&$count): void {
            $count++;
        });
        $callback();

        return $count;
    }
}

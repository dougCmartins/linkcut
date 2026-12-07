<?php

declare(strict_types=1);

namespace Domain\Schedule\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Actions\ListBookingRequests;
use Domain\Schedule\Actions\ShowTodayAgenda;
use Domain\Schedule\Data\AgendaScopeData;
use Domain\Schedule\Data\BookingRequestQueryData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AgendaScopeTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
    }

    public function test_scope_of_one_staff_lists_only_that_staff(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffA] = $this->barberStaff($owner);
        [, $staffB] = $this->barberStaff($owner);
        $this->bookingRequest($owner, '2026-10-20', '10:00', BookingStatus::Pending, 'Corte', ['staff_id' => $staffA]);
        $this->bookingRequest($owner, '2026-10-20', '11:00', BookingStatus::Pending, 'Corte', ['staff_id' => $staffB]);
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed, 'Corte', ['staff_id' => $staffA]);
        $this->bookingRequest($owner, '2026-10-19', '11:00', BookingStatus::Confirmed, 'Corte', ['staff_id' => $staffB]);

        // Act
        [$requests, $today] = $this->read($owner, AgendaScopeData::ofStaff($staffA));

        // Assert
        $this->assertSame([$staffA], array_values(array_unique(array_column($requests, 'staff_id'))));
        $this->assertCount(1, $requests);
        $this->assertSame([$staffA], array_values(array_unique(array_column($today, 'staff_id'))));
        $this->assertCount(1, $today);
    }

    public function test_whole_unit_scope_lists_every_staff_of_the_current_unit_only(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffA] = $this->barberStaff($owner);
        $other = $this->barbershop('navalha');
        $this->bookingRequest($owner, '2026-10-20', '10:00');
        $this->bookingRequest($owner, '2026-10-20', '11:00', BookingStatus::Pending, 'Corte', ['staff_id' => $staffA]);
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-19', '11:00', BookingStatus::Confirmed, 'Corte', ['staff_id' => $staffA]);
        $this->bookingRequest($other, '2026-10-20', '12:00');
        $this->bookingRequest($other, '2026-10-19', '12:00', BookingStatus::Confirmed);

        // Act
        [$requests, $today] = $this->read($owner, AgendaScopeData::wholeUnit());

        // Assert
        $this->assertCount(2, $requests);
        $this->assertCount(2, $today);
        $this->assertNotContains('12:00', array_column($requests, 'starts_at'));
        $this->assertNotContains('12:00', array_column($today, 'starts_at'));
    }

    public function test_empty_scope_lists_nothing(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, '2026-10-20', '10:00');
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed);

        // Act
        [$requests, $today] = $this->read($owner, AgendaScopeData::none());

        // Assert
        $this->assertSame([], $requests);
        $this->assertSame([], $today);
    }

    public function test_the_filter_comes_before_the_200_cap(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffA] = $this->barberStaff($owner);
        [, $staffB] = $this->barberStaff($owner);
        for ($i = 0; $i < 201; $i++) {
            $this->bookingRequest($owner, '2026-10-20', '09:00', BookingStatus::Pending, 'Corte', ['staff_id' => $staffA]);
        }
        $this->bookingRequest($owner, '2026-10-25', '09:00', BookingStatus::Pending, 'Corte', ['staff_id' => $staffB]);

        // Act
        [$requests] = $this->read($owner, AgendaScopeData::ofStaff($staffB));

        // Assert
        $this->assertCount(1, $requests);
        $this->assertSame($staffB, $requests[0]['staff_id']);
    }

    public function test_the_cap_and_chronological_order_hold_after_the_filter(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffA] = $this->barberStaff($owner);
        [, $staffB] = $this->barberStaff($owner);
        foreach (['16:00', '10:00', '13:00'] as $time) {
            $this->bookingRequest($owner, '2026-10-20', $time, BookingStatus::Pending, 'Corte', ['staff_id' => $staffA]);
        }
        for ($i = 0; $i < 198; $i++) {
            $this->bookingRequest($owner, '2026-10-21', '12:00', BookingStatus::Pending, 'Corte', ['staff_id' => $staffA]);
        }
        $this->bookingRequest($owner, '2026-10-20', '09:00', BookingStatus::Pending, 'Corte', ['staff_id' => $staffB]);
        $this->bookingRequest($owner, '2026-10-20', '09:30', BookingStatus::Pending, 'Corte', ['staff_id' => $staffB]);
        foreach (['15:00', '09:00', '11:00'] as $time) {
            $this->bookingRequest($owner, '2026-10-19', $time, BookingStatus::Confirmed, 'Corte', ['staff_id' => $staffA]);
        }
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed, 'Corte', ['staff_id' => $staffB]);

        // Act
        [$requests, $today] = $this->read($owner, AgendaScopeData::ofStaff($staffA));

        // Assert
        $this->assertCount(200, $requests);
        $this->assertSame([$staffA], array_values(array_unique(array_column($requests, 'staff_id'))));
        $this->assertSame(['10:00', '13:00', '16:00'], array_slice(array_column($requests, 'starts_at'), 0, 3));
        $this->assertSame(['09:00', '11:00', '15:00'], array_column($today, 'starts_at'));
        $this->assertSame([$staffA], array_values(array_unique(array_column($today, 'staff_id'))));
    }

    /** @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>} */
    private function read(User $owner, AgendaScopeData $scope): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            app(ListBookingRequests::class)->handle(new BookingRequestQueryData(BookingStatus::Pending), $scope)->toArray(),
            app(ShowTodayAgenda::class)->handle($scope)->toArray(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffMove\Tests\Feature;

use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\StaffMove;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** Extending or making a loan permanent is refused while the origin row has bookings (docs/decisoes/0009 P2). Today is Monday 19/10/2026. */
final class LoanOriginGuardTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
    }

    /** A loan from the main unit to the branch; returns [owner, barber, origin row, move id]. */
    private function lend(string $endsOn = '2026-10-23'): array
    {
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [$barber, $staff] = $this->teamBarber($owner);
        $moveId = (int) $this->move($staff->id, $branchId, ['kind' => 'loan', 'ends_on' => $endsOn])->assertCreated()->json('id');

        return [$owner, $barber, $staff, $moveId];
    }

    public function test_extending_over_a_booking_of_the_origin_row_is_refused_with_the_list(): void
    {
        // Arrange
        [$owner, , $staff, $moveId] = $this->lend('2026-10-23');
        $this->bookingRequest($owner, '2026-10-28', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staff->id]);

        // Act
        $response = $this->patchJson("/api/team/moves/{$moveId}/extend", ['ends_on' => '2026-10-30']);

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'STAFF_HAS_UPCOMING_APPOINTMENTS')->assertJsonPath('data.appointments.0.date', '2026-10-28');
        $this->assertSame('2026-10-23', substr((string) StaffMove::query()->findOrFail($moveId)->getRawOriginal('ends_on'), 0, 10));
    }

    public function test_an_invalid_end_date_is_refused_before_the_origin_bookings_check(): void
    {
        // Arrange
        [$owner, , $staff, $moveId] = $this->lend('2026-10-23');
        $this->bookingRequest($owner, '2026-10-21', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staff->id]);

        // Act
        $response = $this->patchJson("/api/team/moves/{$moveId}/extend", ['ends_on' => '2026-10-22']);

        // Assert
        $response->assertUnprocessable()->assertJsonPath('code', 'LOAN_END_INVALID')->assertJsonMissingPath('data.appointments');
        $this->assertSame('2026-10-23', substr((string) StaffMove::query()->findOrFail($moveId)->getRawOriginal('ends_on'), 0, 10));
    }

    public function test_extending_to_the_exact_date_of_the_origin_booking_is_refused(): void
    {
        // Arrange
        [$owner, , $staff, $moveId] = $this->lend('2026-10-23');
        $this->bookingRequest($owner, '2026-10-30', '15:00', BookingStatus::Pending, attributes: ['staff_id' => $staff->id]);

        // Act
        $response = $this->patchJson("/api/team/moves/{$moveId}/extend", ['ends_on' => '2026-10-30']);

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'STAFF_HAS_UPCOMING_APPOINTMENTS')->assertJsonPath('data.appointments.0.date', '2026-10-30');
        $this->assertSame('2026-10-23', substr((string) StaffMove::query()->findOrFail($moveId)->getRawOriginal('ends_on'), 0, 10));
    }

    public function test_extending_short_of_the_origin_booking_still_works(): void
    {
        // Arrange
        [$owner, , $staff, $moveId] = $this->lend('2026-10-23');
        $this->bookingRequest($owner, '2026-11-05', '15:00', BookingStatus::Pending, attributes: ['staff_id' => $staff->id]);

        // Act
        $response = $this->patchJson("/api/team/moves/{$moveId}/extend", ['ends_on' => '2026-10-30']);

        // Assert
        $response->assertOk()->assertJsonPath('ends_on', '2026-10-30');
    }

    public function test_making_the_loan_permanent_is_refused_with_any_origin_booking(): void
    {
        // Arrange
        [$owner, , $staff, $moveId] = $this->lend('2026-10-23');
        $this->bookingRequest($owner, '2026-12-15', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staff->id]);

        // Act
        $response = $this->postJson("/api/team/moves/{$moveId}/make-permanent");

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'STAFF_HAS_UPCOMING_APPOINTMENTS')->assertJsonPath('data.appointments.0.date', '2026-12-15');
        $this->assertSame('active', StaffMove::query()->findOrFail($moveId)->status->value);
    }

    public function test_ending_the_loan_now_is_still_allowed_with_origin_bookings(): void
    {
        // Arrange
        [$owner, $barber, $staff, $moveId] = $this->lend('2026-10-23');
        $booking = $this->bookingRequest($owner, '2026-11-05', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staff->id]);

        // Act
        $response = $this->postJson("/api/team/moves/{$moveId}/end");

        // Assert
        $response->assertSuccessful()->assertJsonPath('status', 'ended');
        $this->assertSame($owner->tenant_id, $barber->fresh()->tenant_id);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_making_permanent_without_origin_bookings_still_works(): void
    {
        // Arrange
        [, , , $moveId] = $this->lend('2026-10-23');

        // Act
        $response = $this->postJson("/api/team/moves/{$moveId}/make-permanent");

        // Assert
        $response->assertSuccessful()->assertJsonPath('status', 'made_permanent');
    }

    public function test_another_brand_owner_and_a_team_barber_get_no_list(): void
    {
        // Arrange
        [$owner, $barber, $staff, $moveId] = $this->lend('2026-10-23');
        $this->bookingRequest($owner, '2026-10-28', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staff->id]);
        $other = $this->barbershop('outra');
        $this->actingAsOwner($other);

        // Act
        $foreignExtend = $this->patchJson("/api/team/moves/{$moveId}/extend", ['ends_on' => '2026-10-30']);
        $foreignPermanent = $this->postJson("/api/team/moves/{$moveId}/make-permanent");
        $this->app['auth']->forgetGuards();
        Passport::actingAs($barber->fresh());
        $byBarber = $this->patchJson("/api/team/moves/{$moveId}/extend", ['ends_on' => '2026-10-30']);
        $byBarberPermanent = $this->postJson("/api/team/moves/{$moveId}/make-permanent");

        // Assert
        $foreignExtend->assertNotFound()->assertJsonMissingPath('data.appointments');
        $foreignPermanent->assertNotFound()->assertJsonMissingPath('data.appointments');
        $byBarber->assertForbidden()->assertJsonMissingPath('data.appointments');
        $byBarberPermanent->assertForbidden()->assertJsonMissingPath('data.appointments');
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CancelAppointment\Tests\Feature;

use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Notification\Jobs\SendPushToTenant;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Models\BookingSeries;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Team\Actions\CreateOwnerStaff;
use Domain\Team\Data\NewOwnerStaffData;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * POST schedule/requests/{id}/cancel: cancel by the staff (docs/planos/agenda-em-grade T4).
 * "Now" is Monday 2026-10-19 18:00; 2026-10-18 is yesterday and 2026-10-20 tomorrow.
 */
final class CancelAppointmentTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const TODAY = '2026-10-19';

    private const TOMORROW = '2026-10-20';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_owner_cancels_any_appointment_and_the_time_is_free_again(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $barberStaffId] = $this->barberStaff($owner);
        $barbers = $this->bookingRequest($owner, self::TOMORROW, '14:00', attributes: ['staff_id' => $barberStaffId]);
        $own = $this->bookingRequest($owner, self::TOMORROW, '10:00', BookingStatus::Confirmed);
        $timesBefore = $this->freeTimes($owner, self::TOMORROW);
        $this->actingAsOwner($owner);

        // Act
        $cancelBarbers = $this->cancel($barbers);
        $cancelOwn = $this->cancel($own);

        // Assert
        $cancelBarbers->assertOk()->assertJsonPath('id', $barbers->id)->assertJsonPath('status', 'cancelled');
        $cancelOwn->assertOk()->assertJsonPath('id', $own->id)->assertJsonPath('status', 'cancelled');
        $this->assertSame(BookingStatus::Cancelled, $this->statusOf($owner, $barbers));
        $this->assertSame(BookingStatus::Cancelled, $this->statusOf($owner, $own));
        $this->assertNotContains('10:00', $timesBefore);
        $this->assertContains('10:00', $this->freeTimes($owner, self::TOMORROW));
    }

    public function test_owner_can_cancel_a_past_appointment(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $pending = $this->bookingRequest($owner, '2026-10-18', '10:00');
        $confirmed = $this->bookingRequest($owner, '2026-10-18', '14:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $cancelPending = $this->cancel($pending);
        $cancelConfirmed = $this->cancel($confirmed);

        // Assert
        $cancelPending->assertOk()->assertJsonPath('status', 'cancelled');
        $cancelConfirmed->assertOk()->assertJsonPath('status', 'cancelled');
        $this->assertSame(BookingStatus::Cancelled, $this->statusOf($owner, $pending));
        $this->assertSame(BookingStatus::Cancelled, $this->statusOf($owner, $confirmed));
    }

    public function test_barber_cancels_own_appointment(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $pending = $this->bookingRequest($owner, self::TOMORROW, '10:00', attributes: ['staff_id' => $staffId]);
        $confirmed = $this->bookingRequest($owner, self::TOMORROW, '14:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
        $this->actingAsOwner($barber);

        // Act
        $cancelPending = $this->cancel($pending);
        $cancelConfirmed = $this->cancel($confirmed);

        // Assert
        $cancelPending->assertOk()->assertJsonPath('status', 'cancelled');
        $cancelConfirmed->assertOk()->assertJsonPath('status', 'cancelled');
        $this->assertSame(BookingStatus::Cancelled, $this->statusOf($owner, $pending));
        $this->assertSame(BookingStatus::Cancelled, $this->statusOf($owner, $confirmed));
    }

    public function test_barber_cannot_cancel_a_colleagues_appointment(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        [, $colleagueStaffId] = $this->barberStaff($owner);
        $colleagues = $this->bookingRequest($owner, self::TOMORROW, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $colleagueStaffId]);
        $ownersOwn = $this->bookingRequest($owner, self::TOMORROW, '14:00');
        $this->actingAsOwner($barber);

        // Act
        $cancelColleague = $this->cancel($colleagues);
        $cancelOwner = $this->cancel($ownersOwn);

        // Assert
        foreach ([$cancelColleague, $cancelOwner] as $response) {
            $response->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
            $this->assertArrayNotHasKey('client_name', $response->json());
            $this->assertArrayNotHasKey('client_whatsapp', $response->json());
        }
        $this->assertSame(BookingStatus::Confirmed, $this->statusOf($owner, $colleagues));
        $this->assertSame(BookingStatus::Pending, $this->statusOf($owner, $ownersOwn));
    }

    #[DataProvider('finalStatuses')]
    public function test_only_pending_or_confirmed_can_be_cancelled(BookingStatus $status): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $booking = $this->bookingRequest($owner, self::TODAY, '15:00', $status === BookingStatus::Completed ? BookingStatus::Confirmed : $status);
        if ($status === BookingStatus::Completed) {
            $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();
        }
        $financeBefore = $this->financeOf($owner, $booking);

        // Act
        $response = $this->cancel($booking);

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        $this->assertSame($status, $this->statusOf($owner, $booking));
        $this->assertSame($financeBefore, $this->financeOf($owner, $booking));
        if ($status === BookingStatus::Completed) {
            $this->assertCount(1, $financeBefore['revenue']);
            $this->assertCount(1, $financeBefore['commission']);
        }
    }

    /** @return array<string, array{0: BookingStatus}> */
    public static function finalStatuses(): array
    {
        return [
            'completed' => [BookingStatus::Completed],
            'rejected' => [BookingStatus::Rejected],
            'cancelled' => [BookingStatus::Cancelled],
        ];
    }

    public function test_cancel_of_another_tenant_booking_is_not_found(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $otherUnitOwner = $this->otherUnit($owner);
        $otherShop = $this->barbershop('navalha');
        $inOtherUnit = $this->bookingRequest($otherUnitOwner, self::TOMORROW, '10:00', BookingStatus::Confirmed);
        $inOtherShop = $this->bookingRequest($otherShop, self::TOMORROW, '10:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $responses = [
            $this->cancel($inOtherUnit),
            $this->cancel($inOtherShop),
            $this->postJson('/api/schedule/requests/999999/cancel'),
        ];

        // Assert
        foreach ($responses as $response) {
            $response->assertNotFound()->assertJsonPath('code', 'BOOKING_REQUEST_NOT_FOUND');
            $this->assertArrayNotHasKey('client_name', $response->json());
        }
        $this->assertSame(BookingStatus::Confirmed, $this->statusOf($otherUnitOwner, $inOtherUnit));
        $this->assertSame(BookingStatus::Confirmed, $this->statusOf($otherShop, $inOtherShop));
    }

    public function test_cancel_requires_authentication(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, self::TOMORROW, '10:00', BookingStatus::Confirmed);

        // Act
        $response = $this->cancel($booking);

        // Assert
        $response->assertUnauthorized();
        $this->assertSame(BookingStatus::Confirmed, $this->statusOf($owner, $booking));
    }

    public function test_staff_cancel_sends_no_email_and_no_push(): void
    {
        // Arrange
        Notification::fake();
        Mail::fake();
        Queue::fake();
        Bus::fake([SendPushToTenant::class]);
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $byOwner = $this->bookingRequest($owner, self::TOMORROW, '10:00', BookingStatus::Confirmed, attributes: ['client_email' => 'ana@example.com']);
        $byBarber = $this->bookingRequest($owner, self::TOMORROW, '14:00', attributes: ['staff_id' => $staffId, 'client_email' => 'bia@example.com']);

        // Act
        $this->actingAsOwner($owner);
        $ownerCancel = $this->cancel($byOwner);
        $this->actingAsOwner($barber);
        $barberCancel = $this->cancel($byBarber);

        // Assert
        $ownerCancel->assertOk();
        $barberCancel->assertOk();
        Notification::assertNothingSent();
        Mail::assertNothingOutgoing();
        Queue::assertNothingPushed();
        Bus::assertNotDispatched(SendPushToTenant::class);
    }

    public function test_see_unit_agenda_does_not_allow_cancelling_a_colleague(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner, seeUnitAgenda: true);
        [, $colleagueStaffId] = $this->barberStaff($owner);
        $colleagues = $this->bookingRequest($owner, self::TOMORROW, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $colleagueStaffId]);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->cancel($colleagues);

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $this->assertSame(BookingStatus::Confirmed, $this->statusOf($owner, $colleagues));
    }

    public function test_barber_without_staff_in_the_unit_cannot_cancel(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $otherUnitOwner = $this->otherUnit($owner);
        $noStaff = User::factory()->create(['tenant_id' => $owner->tenant_id, 'organization_id' => $owner->organization_id, 'role' => UserRole::Barber]);
        $elsewhere = User::factory()->create(['tenant_id' => $owner->tenant_id, 'organization_id' => $owner->organization_id, 'role' => UserRole::Barber]);
        app(CurrentTenant::class)->run($otherUnitOwner->tenant_id, fn () => Staff::query()->create(['user_id' => $elsewhere->id, 'name' => 'Elsewhere', 'active' => true]));
        $booking = $this->bookingRequest($owner, self::TOMORROW, '10:00', BookingStatus::Confirmed);

        foreach ([$noStaff, $elsewhere] as $barber) {
            $this->actingAsOwner($barber);

            // Act
            $response = $this->cancel($booking);

            // Assert
            $response->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        }
        $this->assertSame(BookingStatus::Confirmed, $this->statusOf($owner, $booking));
    }

    public function test_second_cancel_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, self::TOMORROW, '10:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $first = $this->cancel($booking);
        $second = $this->cancel($booking);

        // Assert
        $first->assertOk()->assertJsonPath('status', 'cancelled');
        $second->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        $this->assertSame(BookingStatus::Cancelled, $this->statusOf($owner, $booking));
    }

    public function test_cancelling_one_occurrence_keeps_the_series(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $series = app(CurrentTenant::class)->run($owner->tenant_id, fn (): BookingSeries => BookingSeries::query()->create([
            'staff_id' => $this->ownerStaffId($owner),
            'created_by_user_id' => $owner->id,
            'periodicity' => 'weekly',
            'occurrences' => 3,
            'starts_on' => self::TOMORROW,
        ]));
        $occurrences = array_map(
            fn (string $date): BookingRequest => $this->bookingRequest($owner, $date, '10:00', BookingStatus::Confirmed, attributes: ['series_id' => $series->id]),
            [self::TOMORROW, '2026-10-27', '2026-11-03'],
        );
        $seriesBefore = $this->seriesRow($owner, $series);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->cancel($occurrences[1]);

        // Assert
        $response->assertOk()->assertJsonPath('status', 'cancelled');
        $this->assertSame(
            [BookingStatus::Confirmed, BookingStatus::Cancelled, BookingStatus::Confirmed],
            array_map(fn (BookingRequest $occurrence): BookingStatus => $this->statusOf($owner, $occurrence), $occurrences),
        );
        $this->assertSame($seriesBefore, $this->seriesRow($owner, $series));
    }

    private function cancel(BookingRequest $booking): TestResponse
    {
        return $this->postJson("/api/schedule/requests/{$booking->id}/cancel");
    }

    private function statusOf(User $owner, BookingRequest $booking): BookingStatus
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): BookingStatus => BookingRequest::query()->whereKey($booking->id)->firstOrFail()->status);
    }

    /** @return list<string> times offered on the public page for "Corte" on that date */
    private function freeTimes(User $owner, string $date): array
    {
        $days = $this->getJson('/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte'))->assertOk()->json('days');

        return collect($days)->firstWhere('date', $date)['times'] ?? [];
    }

    /** @return array{revenue: array<int, mixed>, commission: array<int, mixed>} */
    private function financeOf(User $owner, BookingRequest $booking): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            'revenue' => RevenueEntry::query()->where('booking_request_id', $booking->id)->orderBy('id')->get()->toArray(),
            'commission' => CommissionEntry::query()->where('booking_request_id', $booking->id)->orderBy('id')->get()->toArray(),
        ]);
    }

    /** @return array<string, mixed> */
    private function seriesRow(User $owner, BookingSeries $series): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => BookingSeries::query()->whereKey($series->id)->firstOrFail()->toArray());
    }

    /** A second unit of the same organization, with its own owner and defaults. */
    private function otherUnit(User $owner): User
    {
        $tenant = Tenant::factory()->create(['organization_id' => $owner->organization_id, 'slug' => 'unit-two']);
        app(CurrentTenant::class)->run($tenant->id, fn () => app(CreateDefaultSettings::class)->handle(new DefaultSettingsData));
        $other = User::factory()->create(['tenant_id' => $tenant->id, 'organization_id' => $owner->organization_id]);
        app(CreateOwnerStaff::class)->handle(new NewOwnerStaffData(tenant_id: $tenant->id, user_id: $other->id, name: $other->name));

        return $other;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffAgenda\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Notification\Notifications\BookingEmailNotification;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Team\Actions\CreateOwnerStaff;
use Domain\Team\Data\NewOwnerStaffData;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class BookingOwnershipTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
        Notification::fake();
    }

    private function statusOf(User $owner, BookingRequest $booking): BookingStatus
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): BookingStatus => BookingRequest::query()->whereKey($booking->id)->firstOrFail()->status);
    }

    private function staffIdOf(User $owner, BookingRequest $booking): int
    {
        return (int) app(CurrentTenant::class)->run($owner->tenant_id, fn () => BookingRequest::query()->whereKey($booking->id)->value('staff_id'));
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

    public function test_barber_accepts_and_rejects_own_requests(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $toAccept = $this->bookingRequest($owner, '2026-10-20', '10:00', attributes: ['staff_id' => $staffId, 'client_email' => 'ana@example.com']);
        $toReject = $this->bookingRequest($owner, '2026-10-20', '14:00', attributes: ['staff_id' => $staffId, 'client_email' => 'bia@example.com']);
        $this->actingAsOwner($barber);

        // Act
        $accepted = $this->patchJson("/api/schedule/requests/{$toAccept->id}/accept");
        $rejected = $this->patchJson("/api/schedule/requests/{$toReject->id}/reject");

        // Assert
        $accepted->assertOk()->assertJsonPath('status', 'confirmed');
        $rejected->assertOk()->assertJsonPath('status', 'rejected');
        Notification::assertSentOnDemandTimes(BookingEmailNotification::class, 2);
    }

    public function test_barber_cannot_accept_or_reject_a_colleagues_request(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        [, $colleagueStaffId] = $this->barberStaff($owner);
        $colleague = $this->bookingRequest($owner, '2026-10-20', '10:00', attributes: ['staff_id' => $colleagueStaffId, 'client_email' => 'ana@example.com']);
        $this->actingAsOwner($barber);

        // Act
        $accept = $this->patchJson("/api/schedule/requests/{$colleague->id}/accept");
        $reject = $this->patchJson("/api/schedule/requests/{$colleague->id}/reject");

        // Assert
        foreach ([$accept, $reject] as $response) {
            $response->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
            $this->assertStringNotContainsString('Ana Souza', $response->getContent());
            $this->assertStringNotContainsString('11912345678', $response->getContent());
            $this->assertArrayNotHasKey('client_name', $response->json());
            $this->assertArrayNotHasKey('client_whatsapp', $response->json());
        }
        $this->assertSame(BookingStatus::Pending, $this->statusOf($owner, $colleague));
        Notification::assertNothingSent();
    }

    public function test_the_ownership_check_comes_before_the_status_check(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        [, $colleagueStaffId] = $this->barberStaff($owner);
        $confirmed = $this->bookingRequest($owner, '2026-10-20', '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $colleagueStaffId]);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->patchJson("/api/schedule/requests/{$confirmed->id}/accept");

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
    }

    public function test_the_see_unit_agenda_key_does_not_allow_acting_on_a_colleagues_request(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner, seeUnitAgenda: true);
        [, $colleagueStaffId] = $this->barberStaff($owner);
        $colleague = $this->bookingRequest($owner, '2026-10-20', '10:00', attributes: ['staff_id' => $colleagueStaffId]);
        $this->actingAsOwner($barber);

        // Act
        $list = $this->getJson('/api/schedule/requests?status=pending');
        $accept = $this->patchJson("/api/schedule/requests/{$colleague->id}/accept");
        $reject = $this->patchJson("/api/schedule/requests/{$colleague->id}/reject");

        // Assert
        $list->assertOk();
        $this->assertContains($colleague->id, array_column($list->json(), 'id'));
        $accept->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $reject->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $this->assertSame(BookingStatus::Pending, $this->statusOf($owner, $colleague));
    }

    public function test_owner_accepts_and_rejects_any_request_of_the_unit(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $own = $this->bookingRequest($owner, '2026-10-20', '10:00');
        $barbers = $this->bookingRequest($owner, '2026-10-20', '14:00', attributes: ['staff_id' => $staffId]);
        $this->actingAsOwner($owner);

        // Act
        $accepted = $this->patchJson("/api/schedule/requests/{$own->id}/accept");
        $rejected = $this->patchJson("/api/schedule/requests/{$barbers->id}/reject");

        // Assert
        $accepted->assertOk()->assertJsonPath('status', 'confirmed');
        $rejected->assertOk()->assertJsonPath('status', 'rejected');
    }

    public function test_barber_without_a_staff_record_in_the_unit_cannot_answer_requests(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $otherUnitOwner = $this->otherUnit($owner);
        $noStaff = User::factory()->create(['tenant_id' => $owner->tenant_id, 'organization_id' => $owner->organization_id, 'role' => UserRole::Barber]);
        $elsewhere = User::factory()->create(['tenant_id' => $owner->tenant_id, 'organization_id' => $owner->organization_id, 'role' => UserRole::Barber]);
        app(CurrentTenant::class)->run($otherUnitOwner->tenant_id, fn () => Staff::query()->create(['user_id' => $elsewhere->id, 'name' => 'Elsewhere', 'active' => true]));
        $pending = $this->bookingRequest($owner, '2026-10-20', '10:00');

        foreach ([$noStaff, $elsewhere] as $barber) {
            $this->actingAsOwner($barber);

            // Act
            $accept = $this->patchJson("/api/schedule/requests/{$pending->id}/accept");
            $reject = $this->patchJson("/api/schedule/requests/{$pending->id}/reject");

            // Assert
            $accept->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
            $reject->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        }
        $this->assertSame(BookingStatus::Pending, $this->statusOf($owner, $pending));
    }

    public function test_a_barber_never_answers_a_request_of_another_unit_or_tenant(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $otherUnitOwner = $this->otherUnit($owner);
        $otherShop = $this->barbershop('navalha');
        $inOtherUnit = $this->bookingRequest($otherUnitOwner, '2026-10-20', '10:00');
        $inOtherShop = $this->bookingRequest($otherShop, '2026-10-20', '10:00');
        $this->actingAsOwner($barber);

        foreach ([$inOtherUnit, $inOtherShop] as $foreign) {
            // Act
            $accept = $this->patchJson("/api/schedule/requests/{$foreign->id}/accept");
            $reject = $this->patchJson("/api/schedule/requests/{$foreign->id}/reject");

            // Assert
            $accept->assertNotFound()->assertJsonPath('code', 'BOOKING_REQUEST_NOT_FOUND');
            $reject->assertNotFound()->assertJsonPath('code', 'BOOKING_REQUEST_NOT_FOUND');
            foreach ([$accept, $reject] as $response) {
                $this->assertArrayNotHasKey('client_name', $response->json());
                $this->assertArrayNotHasKey('client_whatsapp', $response->json());
            }
        }
    }

    public function test_barber_cannot_reopen_or_reassign(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $completed = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Completed, attributes: ['staff_id' => $staffId]);
        [, $colleagueStaffId] = $this->barberStaff($owner);
        $colleagueCompleted = $this->bookingRequest($owner, '2026-10-19', '16:00', BookingStatus::Completed, attributes: ['staff_id' => $colleagueStaffId]);
        $colleaguePending = $this->bookingRequest($owner, '2026-10-20', '10:00', attributes: ['staff_id' => $colleagueStaffId]);
        $this->actingAsOwner($barber);

        // Act
        $reopenOwn = $this->postJson("/api/schedule/requests/{$completed->id}/reopen");
        $reopenColleague = $this->postJson("/api/schedule/requests/{$colleagueCompleted->id}/reopen");
        $reassign = $this->postJson("/api/schedule/requests/{$colleaguePending->id}/reassign", ['staff_id' => $staffId]);
        $completeColleague = $this->postJson("/api/schedule/requests/{$colleaguePending->id}/complete");

        // Assert
        foreach ([$reopenOwn, $reopenColleague, $reassign] as $response) {
            $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        }
        $completeColleague->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $this->assertSame(BookingStatus::Completed, $this->statusOf($owner, $completed));
        $this->assertSame(BookingStatus::Pending, $this->statusOf($owner, $colleaguePending));
        $this->assertSame(BookingStatus::Completed, $this->statusOf($owner, $colleagueCompleted));
        $this->assertSame(BookingStatus::Completed, $this->statusOf($owner, $completed));
        $this->assertSame($colleagueStaffId, $this->staffIdOf($owner, $colleaguePending));
    }
}

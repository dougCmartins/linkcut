<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\BookingSettings;
use Domain\Settings\Models\Service;
use Domain\Settings\Support\PublicSettingsCache;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** 2026-10-19 is a Monday; "now" is 10:00 that day. Owner hours: Mon-Fri 09-19, Sat 09-14, Sun closed. */
final class PanelFreeTimesTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
    }

    private function url(User $owner, int $staffId, string $date, string $service = 'Corte'): string
    {
        return "/api/schedule/free-times?staff_id={$staffId}&date={$date}&service_ids[]=".$this->serviceId($owner, $service);
    }

    public function test_returns_the_free_times_of_the_day(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson($this->url($owner, $staffId, '2026-10-21'));

        // Assert
        $response->assertOk()->assertJsonPath('is_open', true)->assertJsonPath('staff_id', $staffId)->assertJsonPath('date', '2026-10-21');
        $times = $response->json('times');
        $this->assertContains('09:00', $times);
        $this->assertNotContains('10:00', $times);
        $this->assertNotContains('10:30', $times);
        $this->assertContains('11:00', $times);
        $this->assertNotContains('18:30', $times);
    }

    public function test_matches_the_public_availability(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->bookingRequest($owner, '2026-10-22', '14:00', BookingStatus::Pending);
        $serviceId = $this->serviceId($owner, 'Corte');
        $this->actingAsOwner($owner);

        // Act
        $panel = $this->getJson($this->url($owner, $staffId, '2026-10-22'))->assertOk()->json('times');
        $public = collect($this->getJson("/api/public/rafael/availability?service_ids[]={$serviceId}&staff_id={$staffId}")->json('days'))
            ->keyBy('date')['2026-10-22']['times'];

        // Assert
        $this->assertNotEmpty($panel);
        $this->assertSame($public, $panel);
    }

    public function test_closed_day_has_no_times(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson($this->url($owner, $staffId, '2026-10-25'));

        // Assert
        $response->assertOk()->assertJsonPath('is_open', false)->assertJsonPath('times', []);
    }

    public function test_scope_and_tenant(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner);
        [, $colleagueStaffId] = $this->barberStaff($owner);
        $other = $this->barbershop('outra');
        $otherStaffId = $this->ownerStaffId($other);

        // Act
        Passport::actingAs($barber);
        $own = $this->getJson($this->url($owner, $barberStaffId, '2026-10-21'));
        $colleague = $this->getJson($this->url($owner, $colleagueStaffId, '2026-10-21'));
        $ownerOfUnit = $this->getJson($this->url($owner, $this->ownerStaffId($owner), '2026-10-21'));
        $this->actingAsOwner($owner);
        $otherUnit = $this->getJson($this->url($owner, $otherStaffId, '2026-10-21'));

        // Assert
        $own->assertOk();
        $colleague->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $ownerOfUnit->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $otherUnit->assertNotFound();
    }

    public function test_started_times_of_today_are_listed(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->actingAsOwner($owner);

        // Act
        $times = $this->getJson($this->url($owner, $staffId, '2026-10-19'))->assertOk()->json('times');

        // Assert
        $this->assertContains('09:00', $times);
        $this->assertContains('10:00', $times);
    }

    public function test_ignores_the_public_booking_window(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            BookingSettings::query()->update(['booking_window_days' => 7]);
            app(PublicSettingsCache::class)->forget();
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson($this->url($owner, $staffId, '2026-12-18'));

        // Assert
        $response->assertOk()->assertJsonPath('is_open', true);
        $this->assertContains('09:00', $response->json('times'));
    }

    public function test_respects_the_weekdays_of_the_service(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            Service::query()->where('name', 'Corte')->update(['available_weekdays' => json_encode([2])]);
            app(PublicSettingsCache::class)->forget();
        });
        $this->actingAsOwner($owner);

        // Act
        $monday = $this->getJson($this->url($owner, $staffId, '2026-10-26'));
        $tuesday = $this->getJson($this->url($owner, $staffId, '2026-10-20'));

        // Assert
        $monday->assertOk()->assertJsonPath('times', []);
        $this->assertNotEmpty($tuesday->json('times'));
    }

    public function test_requires_authentication(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $url = $this->url($owner, $this->ownerStaffId($owner), '2026-10-21');
        $this->app['auth']->forgetGuards();

        // Act
        $response = $this->getJson($url);

        // Assert
        $response->assertUnauthorized();
    }
}

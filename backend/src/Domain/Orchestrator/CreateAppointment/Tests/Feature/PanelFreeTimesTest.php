<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\BookingSettings;
use Domain\Settings\Models\Service;
use Domain\Settings\Support\PublicSettingsCache;
use Domain\Team\Models\StaffHourOverride;
use Domain\Team\Models\StaffService;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** 2026-10-19 is a Monday; "now" is 10:00 that day. Owner hours: Mon-Fri 09-19, Sat 09-14, Sun closed. */
final class PanelFreeTimesTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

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

    public function test_panel_follows_the_override(): void
    {
        // Arrange (Sunday 25 opened 09–12, Wednesday 21 closed; Tuesday 20 keeps the weekly hours)
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($staffId): void {
            StaffHourOverride::query()->create(['staff_id' => $staffId, 'starts_on' => '2026-10-25', 'ends_on' => '2026-10-25', 'is_open' => true, 'opens_at' => '09:00', 'closes_at' => '12:00']);
            StaffHourOverride::query()->create(['staff_id' => $staffId, 'starts_on' => '2026-10-21', 'ends_on' => '2026-10-21', 'is_open' => false]);
        });
        $this->actingAsOwner($owner);

        // Act
        $sunday = $this->getJson($this->url($owner, $staffId, '2026-10-25'));
        $wednesday = $this->getJson($this->url($owner, $staffId, '2026-10-21'));
        $tuesday = $this->getJson($this->url($owner, $staffId, '2026-10-20'));

        // Assert
        $sunday->assertOk()->assertJsonPath('is_open', true)->assertJsonPath('times', ['09:00', '09:30', '10:00', '10:30', '11:00']);
        $wednesday->assertOk()->assertJsonPath('is_open', false)->assertJsonPath('times', []);
        $tuesday->assertOk()->assertJsonPath('is_open', true)->assertJsonPath('times.0', '09:00');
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

    /** @return array<string, mixed> the creation body for the same barber, day and service, without fit_in */
    private function creationBody(int $staffId, int $serviceId, string $date, string $time): array
    {
        return [
            'staff_id' => $staffId,
            'service_ids' => [$serviceId],
            'date' => $date,
            'time' => $time,
            'client_name' => 'Maria Lima',
            'client_whatsapp' => '11912345678',
        ];
    }

    public function test_loaned_staff_has_no_free_times_after_the_loan_ends(): void
    {
        // Arrange: the main unit lends a barber to the branch until Wednesday 21/10.
        $owner = $this->barbershop();
        $branchId = $this->branchOf($owner);
        [, $origin] = $this->teamBarber($owner);
        $loanedStaffId = (int) $this->move($origin->id, $branchId, ['kind' => 'loan', 'ends_on' => '2026-10-21'])->assertCreated()->json('to_staff_id');
        $serviceId = $this->servicesOf($branchId)[0];
        $headers = ['X-Unit' => (string) $branchId];
        $url = fn (string $date): string => "/api/schedule/free-times?staff_id={$loanedStaffId}&date={$date}&service_ids[]={$serviceId}";
        Queue::fake();
        Notification::fake();

        // Act
        $lastDay = $this->getJson($url('2026-10-21'), $headers);
        $after = $this->getJson($url('2026-10-22'), $headers);
        $creationAfter = $this->postJson('/api/schedule/appointments', $this->creationBody($loanedStaffId, $serviceId, '2026-10-22', '10:00'), $headers);

        // Assert
        $lastDay->assertOk()->assertJsonPath('is_open', true);
        $this->assertNotEmpty($lastDay->json('times'));
        $after->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertSame([$creationAfter->status(), $creationAfter->json('code')], [$after->status(), $after->json('code')]);
    }

    /** @return array<string, array{0: list<string>, 1: bool}> services linked to the barber, refused */
    public static function serviceLinks(): array
    {
        return [
            'linked services miss the asked one' => [['Barba'], true],
            'no link at all' => [[], false],
            'linked services cover the asked one' => [['Corte', 'Barba'], false],
        ];
    }

    /** @param list<string> $linked */
    #[DataProvider('serviceLinks')]
    public function test_staff_that_does_not_do_the_service_is_refused(array $linked, bool $refused): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $serviceId = $this->serviceId($owner, 'Corte');
        $linkedIds = array_map(fn (string $name): int => $this->serviceId($owner, $name), $linked);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($staffId, $linkedIds): void {
            StaffService::query()->where('staff_id', $staffId)->delete();
            foreach ($linkedIds as $linkedId) {
                StaffService::query()->create(['staff_id' => $staffId, 'service_id' => $linkedId]);
            }
        });
        Queue::fake();
        Notification::fake();
        $this->actingAsOwner($owner);

        // Act
        $list = $this->getJson($this->url($owner, $staffId, '2026-10-21'));
        $creation = $this->postJson('/api/schedule/appointments', $this->creationBody($staffId, $serviceId, '2026-10-21', '10:00'));

        // Assert
        if ($refused) {
            $list->assertJsonPath('code', 'STAFF_SERVICE_UNAVAILABLE');
            $this->assertSame([$creation->status(), $creation->json('code')], [$list->status(), $list->json('code')]);

            return;
        }
        $list->assertOk()->assertJsonPath('is_open', true);
        $this->assertContains('10:00', $list->json('times'));
        $creation->assertCreated();
    }

    public function test_a_listed_time_is_accepted_by_the_creation(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $serviceId = $this->serviceId($owner, 'Corte');
        $this->bookingRequest($owner, '2026-10-21', '11:00', BookingStatus::Confirmed);
        Queue::fake();
        Notification::fake();
        $this->actingAsOwner($owner);
        $times = $this->getJson($this->url($owner, $staffId, '2026-10-21'))->assertOk()->json('times');
        $this->assertNotEmpty($times);

        // Act
        $first = $this->postJson('/api/schedule/appointments', $this->creationBody($staffId, $serviceId, '2026-10-21', $times[0]));
        $last = $this->postJson('/api/schedule/appointments', $this->creationBody($staffId, $serviceId, '2026-10-21', $times[count($times) - 1]));

        // Assert
        $first->assertCreated()->assertJsonPath('starts_at', $times[0])->assertJsonPath('is_fit_in', false);
        $last->assertCreated()->assertJsonPath('starts_at', $times[count($times) - 1])->assertJsonPath('is_fit_in', false);
    }
}

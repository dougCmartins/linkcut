<?php

declare(strict_types=1);

namespace Domain\Orchestrator\PublicBooking\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Identity\Models\User;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Service;
use Domain\Settings\Support\PublicSettingsCache;
use Domain\Settings\Tests\Concerns\SettingsPayloads;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ServiceAvailabilityWeekdaysTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use SettingsPayloads;

    /** 2026-10-19 is a Monday (1); 2026-10-20 is a Tuesday (2). */
    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('08:00');
    }

    /** @param list<int>|null $weekdays */
    private function restrict(User $owner, string $service, ?array $weekdays): void
    {
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($service, $weekdays): void {
            Service::query()->where('name', $service)->update(['available_weekdays' => $weekdays === null ? null : json_encode($weekdays)]);
            app(PublicSettingsCache::class)->forget();
        });
    }

    /** @return array<string, list<string>> times by date */
    private function timesByDate(string $url): array
    {
        return collect($this->getJson($url)->json('days'))->mapWithKeys(fn (array $day): array => [$day['date'] => $day['times']])->all();
    }

    /** @return array<string, mixed> */
    private function bookingPayload(int $serviceId, string $date, string $time = '10:00'): array
    {
        return [
            'client_name' => 'João Silva',
            'client_whatsapp' => '(11) 91234-5678',
            'client_email' => 'joao@example.com',
            'service_ids' => [$serviceId],
            'date' => $date,
            'time' => $time,
        ];
    }

    public function test_only_allowed_weekdays_have_times(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $unrestricted = $this->timesByDate('/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte'));
        $this->restrict($owner, 'Corte', [2]);

        // Act
        $days = $this->timesByDate('/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte'));

        // Assert
        $this->assertNotEmpty($unrestricted['2026-10-19']);
        $this->assertSame([], $days['2026-10-19']);
        $this->assertSame($unrestricted['2026-10-20'], $days['2026-10-20']);
        foreach ($days as $date => $times) {
            if (date('w', strtotime($date)) !== '2') {
                $this->assertSame([], $times, $date);
            }
        }
    }

    public function test_multi_service_uses_intersection(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $url = '/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte').'&service_ids[]='.$this->serviceId($owner, 'Barba');
        $this->restrict($owner, 'Corte', [1, 2]);
        $this->restrict($owner, 'Barba', [2, 3]);

        // Act
        $intersected = $this->timesByDate($url);
        $this->restrict($owner, 'Barba', [3]);
        $empty = $this->timesByDate($url);

        // Assert
        $this->assertSame([], $intersected['2026-10-19']);
        $this->assertNotEmpty($intersected['2026-10-20']);
        $this->assertSame([], $intersected['2026-10-21']);
        $this->assertSame([], array_merge(...array_values($empty)));
    }

    public function test_booking_on_disallowed_weekday_is_rejected(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $serviceId = $this->serviceId($owner, 'Corte');
        $this->restrict($owner, 'Corte', [3]);

        // Act
        $response = $this->postJson('/api/public/rafael/booking-requests', $this->bookingPayload($serviceId, '2026-10-20'));

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame(0, BookingRequest::withoutTenantScope()->count());
    }

    public function test_booking_on_allowed_weekday_works(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $serviceId = $this->serviceId($owner, 'Corte');
        $this->restrict($owner, 'Corte', [2]);

        // Act
        $response = $this->postJson('/api/public/rafael/booking-requests', $this->bookingPayload($serviceId, '2026-10-20'));

        // Assert
        $response->assertCreated();
        $this->assertSame(1, BookingRequest::withoutTenantScope()->count());
    }

    public function test_restriction_is_tenant_scoped(): void
    {
        // Arrange
        $ownerA = $this->barbershop('rafael');
        $ownerB = $this->barbershop('outra');
        $urlA = '/api/public/rafael/availability?service_ids[]='.$this->serviceId($ownerA, 'Corte');
        $urlB = '/api/public/outra/availability?service_ids[]='.$this->serviceId($ownerB, 'Corte');
        $this->restrict($ownerA, 'Corte', [3]);
        $this->timesByDate($urlA); // warms the public cache of A with the restriction

        // Act
        $daysB = $this->timesByDate($urlB);
        $daysA = $this->timesByDate($urlA);
        $booking = $this->postJson('/api/public/outra/booking-requests', $this->bookingPayload($this->serviceId($ownerB, 'Corte'), '2026-10-20'));

        // Assert
        $this->assertNotEmpty($daysB['2026-10-19']);
        $this->assertNotEmpty($daysB['2026-10-20']);
        $this->assertSame([], $daysA['2026-10-19']);
        $this->assertSame([], $daysA['2026-10-20']);
        $this->assertNotEmpty($daysA['2026-10-21']);
        $booking->assertCreated();
    }

    public function test_weekday_uses_the_barbershop_timezone(): void
    {
        // Arrange: 2026-10-19 20:00 UTC is already Tuesday 09:00 in Auckland
        $owner = $this->barbershop();
        Tenant::query()->whereKey($owner->tenant_id)->update(['timezone' => 'Pacific/Auckland']);
        $this->travelTo(CarbonImmutable::parse('2026-10-19 20:00', 'UTC'));
        $this->restrict($owner, 'Corte', [2]);

        // Act
        $days = $this->timesByDate('/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte'));

        // Assert
        $this->assertSame('2026-10-20', array_key_first($days));
        $this->assertNotEmpty($days['2026-10-20']);
    }

    public function test_cache_is_invalidated(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $url = '/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte');
        $before = $this->timesByDate($url);
        $this->actingAsOwner($owner);
        $services = $this->getJson('/api/settings')->json('schedule.services');
        $services[0]['available_weekdays'] = [2];

        // Act
        $this->putJson('/api/settings/schedule', $this->schedulePayload(['services' => $services]))->assertOk();
        $after = $this->timesByDate($url);

        // Assert
        $this->assertNotEmpty($before['2026-10-19']);
        $this->assertSame([], $after['2026-10-19']);
        $this->assertNotEmpty($after['2026-10-20']);
    }
}

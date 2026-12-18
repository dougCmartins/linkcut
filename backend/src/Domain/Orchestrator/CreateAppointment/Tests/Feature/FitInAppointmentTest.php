<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Tests\Feature;

use Domain\Client\Models\Client;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\BookingSettings;
use Domain\Settings\Models\Service;
use Domain\Settings\Support\PublicSettingsCache;
use Domain\Team\Models\StaffBusinessHour;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Fit-in (F59, D6 = A, D10 = A). 2026-10-19 is a Monday; "now" is 10:00 that day. Owner hours: Mon-Fri 09-19, Sat 09-14, Sun closed.
 */
final class FitInAppointmentTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
        Queue::fake();
    }

    /** @param array<string, mixed> $overrides */
    private function payload(User $owner, ?int $staffId = null, array $overrides = []): array
    {
        return [
            'staff_id' => $staffId ?? $this->ownerStaffId($owner),
            'service_ids' => [$this->serviceId($owner, 'Corte')],
            'date' => '2026-10-21',
            'time' => '10:00',
            'client_name' => 'Maria Lima',
            'client_whatsapp' => '(11) 91234-5678',
            'client_email' => 'maria@example.com',
            'fit_in' => true,
            ...$overrides,
        ];
    }

    private function bookingCount(): int
    {
        return BookingRequest::withoutGlobalScopes()->count();
    }

    private function inTenant(User $owner, callable $callback): mixed
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, $callback);
    }

    public function test_owner_fits_in_over_an_existing_booking(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $original = $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Confirmed);
        $before = BookingRequest::withoutGlobalScopes()->findOrFail($original->id)->getAttributes();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['time' => '10:15']));

        // Assert
        $response->assertCreated()
            ->assertJsonPath('is_fit_in', true)
            ->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('starts_at', '10:15');
        $this->assertSame(2, $this->bookingCount());
        $this->assertSame($before, BookingRequest::withoutGlobalScopes()->findOrFail($original->id)->getAttributes());
        $this->assertTrue(BookingRequest::withoutGlobalScopes()->findOrFail($response->json('id'))->is_fit_in);
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> case, date, time */
    public static function ignoredRules(): array
    {
        return [
            'outside the hours' => ['hours', '2026-10-21', '08:00'],
            'closed day' => ['closed', '2026-10-25', '10:00'],
            'inside the break' => ['break', '2026-10-21', '12:00'],
            'inside a block' => ['block', '2026-10-21', '15:00'],
            'weekday not allowed for the service' => ['weekday', '2026-10-21', '10:00'],
        ];
    }

    #[DataProvider('ignoredRules')]
    public function test_fit_in_ignores_hours_breaks_and_blocks(string $case, string $date, string $time): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->inTenant($owner, function () use ($case, $staffId): void {
            if ($case === 'break') {
                StaffBusinessHour::query()->where('staff_id', $staffId)->where('weekday', 3)->update(['break_starts_at' => '12:00', 'break_ends_at' => '13:00']);
            }
            if ($case === 'block') {
                StaffTimeBlock::query()->create(['staff_id' => $staffId, 'starts_at' => '2026-10-21 15:00', 'ends_at' => '2026-10-21 16:00']);
            }
            if ($case === 'weekday') {
                Service::query()->where('name', 'Corte')->update(['available_weekdays' => json_encode([2])]);
                app(PublicSettingsCache::class)->forget();
            }
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => $date, 'time' => $time]));

        // Assert
        $response->assertCreated()->assertJsonPath('is_fit_in', true)->assertJsonPath('date', $date)->assertJsonPath('starts_at', $time);
        $this->assertSame(1, $this->bookingCount());
    }

    public function test_barber_cannot_fit_in(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->inTenant($owner, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $staffId));
        [, $colleagueStaffId] = $this->barberStaff($owner);
        Passport::actingAs($barber);

        // Act
        $own = $this->postJson('/api/schedule/appointments', $this->payload($owner, $staffId));
        $colleague = $this->postJson('/api/schedule/appointments', $this->payload($owner, $colleagueStaffId));

        // Assert
        $own->assertForbidden()->assertJsonPath('code', 'FIT_IN_NOT_ALLOWED');
        $colleague->assertForbidden();
        $this->assertSame(0, $this->bookingCount());
        $this->assertNull(Client::query()->where('email', 'maria@example.com')->first());
    }

    public function test_fit_in_keeps_the_hard_limits(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('outra');
        $otherStaffId = $this->ownerStaffId($other);
        $this->actingAsOwner($owner);

        // Act
        $past = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => '2026-10-16']));
        $otherUnit = $this->postJson('/api/schedule/appointments', $this->payload($owner, $otherStaffId));

        // Assert
        $past->assertUnprocessable()->assertJsonPath('code', 'DATE_IN_THE_PAST');
        $otherUnit->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertSame(0, $this->bookingCount());
        $this->assertSame(0, Client::query()->count());
    }

    public function test_fit_in_is_refused_during_vacation(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->inTenant($owner, function (): void {
            BookingSettings::query()->update(['vacation_enabled' => true, 'vacation_starts_on' => '2026-10-21', 'vacation_ends_on' => '2026-10-23']);
            app(PublicSettingsCache::class)->forget();
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner));

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame(0, $this->bookingCount());
        $this->assertNull(Client::query()->where('email', 'maria@example.com')->first());
    }

    public function test_fit_in_holds_the_time_for_the_public_page(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $url = '/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte').'&staff_id='.$staffId;
        $before = collect($this->getJson($url)->json('days'))->keyBy('date')['2026-10-21']['times'];
        $this->actingAsOwner($owner);

        // Act
        $this->postJson('/api/schedule/appointments', $this->payload($owner))->assertCreated();
        $after = collect($this->getJson($url)->json('days'))->keyBy('date')['2026-10-21']['times'];

        // Assert
        $this->assertContains('10:00', $before);
        $this->assertNotContains('10:00', $after);
    }

    public function test_listings_expose_the_fit_in_flag(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => '2026-10-19', 'time' => '11:00']))->assertCreated();

        // Act
        $today = $this->getJson('/api/schedule/today');
        $requests = $this->getJson('/api/schedule/requests?status=confirmed');

        // Assert
        $today->assertOk();
        $this->assertSame([['11:00', true], ['15:00', false]], array_map(fn (array $item): array => [$item['starts_at'], $item['is_fit_in']], $today->json()));
        $this->assertSame([['11:00', true], ['15:00', false]], array_map(fn (array $item): array => [$item['starts_at'], $item['is_fit_in']], $requests->json()));
    }

    private function cutLastsOneHour(User $owner): void
    {
        $this->inTenant($owner, function (): void {
            Service::query()->where('name', 'Corte')->update(['duration_minutes' => 60]);
            app(PublicSettingsCache::class)->forget();
        });
    }

    /** @return array<string, array{0: string}> time (Corte lasts 60 min) */
    public static function timesThatCrossMidnight(): array
    {
        return [
            'ends at 00:30' => ['23:30'],
            'ends exactly at 00:00' => ['23:00'],
        ];
    }

    #[DataProvider('timesThatCrossMidnight')]
    public function test_fit_in_that_crosses_midnight_is_refused(string $time): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->cutLastsOneHour($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['time' => $time, 'client_email' => 'novo@example.com']));

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame(0, $this->bookingCount());
        $this->assertNull(Client::query()->where('email', 'novo@example.com')->first());
    }

    public function test_fit_in_that_ends_before_midnight_is_created(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->cutLastsOneHour($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['time' => '22:59']));

        // Assert
        $response->assertCreated()
            ->assertJsonPath('is_fit_in', true)
            ->assertJsonPath('starts_at', '22:59')
            ->assertJsonPath('ends_at', '23:59');
        $this->assertGreaterThan($response->json('starts_at'), $response->json('ends_at'));
        $this->assertSame(1, $this->bookingCount());
    }
}

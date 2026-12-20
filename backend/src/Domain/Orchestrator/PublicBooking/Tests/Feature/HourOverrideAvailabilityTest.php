<?php

declare(strict_types=1);

namespace Domain\Orchestrator\PublicBooking\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\StaffHourOverride;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Hours overrides on the public page (AC66, AC67, AC70, AC71, AC73). "Now" is Monday 2026-10-19 08:00; the window
 * runs to Sunday 2026-10-25. Weekly hours: Mon–Fri 09–19, Sat 09–14, Sun closed. Corte = 45 min, every 30 min.
 */
final class HourOverrideAvailabilityTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
        Notification::fake();
        Queue::fake();
    }

    /** @param array<string, mixed> $attributes */
    private function override(User $owner, int $staffId, string $startsOn, string $endsOn, array $attributes = []): void
    {
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffHourOverride::query()->create([
            'staff_id' => $staffId,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'is_open' => true,
            'opens_at' => '10:00',
            'closes_at' => '16:00',
            ...$attributes,
        ]));
    }

    /** @return array<string, list<string>> date => free times of the owner's staff */
    private function days(User $owner, string $slug = 'rafael'): array
    {
        $serviceId = $this->serviceId($owner, 'Corte');
        $staffId = $this->ownerStaffId($owner);

        return collect($this->getJson("/api/public/{$slug}/availability?service_ids[]={$serviceId}&staff_id={$staffId}")->assertOk()->json('days'))
            ->mapWithKeys(fn (array $day): array => [$day['date'] => $day['times']])
            ->all();
    }

    /** @return array<string, mixed> */
    private function bookingPayload(User $owner, string $date, string $time, ?int $staffId, string $email): array
    {
        return [
            'client_name' => 'João Silva',
            'client_whatsapp' => '(11) 91234-5678',
            'client_email' => $email,
            'service_ids' => [$this->serviceId($owner, 'Corte')],
            'staff_id' => $staffId,
            'date' => $date,
            'time' => $time,
        ];
    }

    public function test_override_replaces_the_weekly_hours_only_inside_the_period(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->override($owner, $staffId, '2026-10-21', '2026-10-22', ['break_starts_at' => '13:00', 'break_ends_at' => '14:00']);
        $this->override($owner, $staffId, '2026-10-23', '2026-10-23', ['is_open' => false, 'opens_at' => null, 'closes_at' => null]);
        $this->override($owner, $staffId, '2026-10-25', '2026-10-25', ['opens_at' => '09:00', 'closes_at' => '12:00']);

        // Act
        $days = $this->days($owner);

        // Assert
        $inside = ['10:00', '10:30', '11:00', '11:30', '12:00', '14:00', '14:30', '15:00'];
        $this->assertSame($inside, $days['2026-10-21']);
        $this->assertSame($inside, $days['2026-10-22']);
        $this->assertSame([], $days['2026-10-23']);
        $this->assertSame(['09:00', '09:30', '10:00', '10:30', '11:00'], $days['2026-10-25']);
        $this->assertSame('09:00', $days['2026-10-20'][0]);
        $this->assertSame('18:00', $days['2026-10-20'][array_key_last($days['2026-10-20'])]);
        $this->assertSame('13:00', $days['2026-10-24'][array_key_last($days['2026-10-24'])]);
    }

    public function test_public_request_follows_the_override(): void
    {
        // Arrange (Sunday opened 09–12; Wednesday narrowed to 10–16)
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->override($owner, $staffId, '2026-10-25', '2026-10-25', ['opens_at' => '09:00', 'closes_at' => '12:00']);
        $this->override($owner, $staffId, '2026-10-21', '2026-10-21');

        // Act
        $insideOverride = $this->postJson('/api/public/rafael/booking-requests', $this->bookingPayload($owner, '2026-10-25', '09:00', $staffId, 'a@example.com'));
        $anyBarberInsideOverride = $this->postJson('/api/public/rafael/booking-requests', $this->bookingPayload($owner, '2026-10-25', '10:00', null, 'b@example.com'));
        $weeklyOnly = $this->postJson('/api/public/rafael/booking-requests', $this->bookingPayload($owner, '2026-10-21', '09:00', $staffId, 'c@example.com'));
        $anyBarberWeeklyOnly = $this->postJson('/api/public/rafael/booking-requests', $this->bookingPayload($owner, '2026-10-21', '17:00', null, 'd@example.com'));

        // Assert
        $insideOverride->assertCreated()->assertJsonPath('date', '2026-10-25')->assertJsonPath('time', '09:00');
        $anyBarberInsideOverride->assertCreated()->assertJsonPath('time', '10:00');
        $weeklyOnly->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $anyBarberWeeklyOnly->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
    }

    public function test_changes_show_up_immediately(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $before = $this->days($owner)['2026-10-25'];
        $this->actingAsOwner($owner);

        // Act
        $created = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", [
            'starts_on' => '2026-10-25',
            'ends_on' => '2026-10-25',
            'is_open' => true,
            'opens_at' => '09:00',
            'closes_at' => '12:00',
        ])->assertCreated();
        $afterCreate = $this->days($owner)['2026-10-25'];
        $this->deleteJson("/api/team/staff/{$staffId}/hour-overrides/".$created->json('id'))->assertNoContent();
        $afterDelete = $this->days($owner)['2026-10-25'];

        // Assert
        $this->assertSame([], $before);
        $this->assertSame(['09:00', '09:30', '10:00', '10:30', '11:00'], $afterCreate);
        $this->assertSame([], $afterDelete);
    }

    public function test_delete_restores_the_weekly_availability(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $weekly = $this->days($owner);
        $this->actingAsOwner($owner);
        $created = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", [
            'starts_on' => '2026-10-20',
            'ends_on' => '2026-10-21',
            'is_open' => false,
        ])->assertCreated();
        $closed = $this->days($owner);

        // Act
        $this->deleteJson("/api/team/staff/{$staffId}/hour-overrides/".$created->json('id'))->assertNoContent();
        $restored = $this->days($owner);

        // Assert
        $this->assertSame([[], []], [$closed['2026-10-20'], $closed['2026-10-21']]);
        $this->assertNotEmpty($weekly['2026-10-20']);
        $this->assertSame($weekly, $restored);
    }

    public function test_other_tenant_override_is_ignored(): void
    {
        // Arrange (a row of another unit pointing at this barber, and one on the other unit's own barber)
        $owner = $this->barbershop();
        $other = $this->barbershop('outra');
        $staffId = $this->ownerStaffId($owner);
        $weekly = $this->days($owner);
        $this->override($other, $staffId, '2026-10-20', '2026-10-25', ['is_open' => false, 'opens_at' => null, 'closes_at' => null]);
        $this->override($other, $this->ownerStaffId($other), '2026-10-20', '2026-10-25', ['is_open' => false, 'opens_at' => null, 'closes_at' => null]);

        // Act
        $days = $this->days($owner);
        $otherDays = $this->days($other, 'outra');

        // Assert
        $this->assertSame($weekly, $days);
        $this->assertSame([], $otherDays['2026-10-21']);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffSchedule\Tests\Concerns\StaffBlocksFixtures;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Team\Actions\CreateOwnerStaff;
use Domain\Team\Data\NewOwnerStaffData;
use Domain\Team\Models\StaffHourOverride;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StaffHourOverridesTest extends TestCase
{
    use RefreshDatabase;
    use StaffBlocksFixtures;

    public function test_owner_manages_and_barber_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $staffId);
        $foreignOwner = $this->otherUnit($owner);
        $foreignStaffId = $this->ownerStaffId($foreignOwner);
        $this->actingAsOwner($owner);

        // Act
        $later = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-11-02', '2026-11-06'));
        $earlier = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", [
            ...$this->overridePayload('2026-10-20', '2026-10-22'),
            'is_open' => false,
            'opens_at' => null,
            'closes_at' => null,
        ]);
        $list = $this->getJson("/api/team/staff/{$staffId}/hour-overrides");
        $foreign = $this->postJson("/api/team/staff/{$foreignStaffId}/hour-overrides", $this->overridePayload('2026-10-20', '2026-10-22'));
        $this->actingAsOwner($barber);
        $barberResponses = [
            $this->getJson("/api/team/staff/{$staffId}/hour-overrides"),
            $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-12-01', '2026-12-02')),
            $this->deleteJson("/api/team/staff/{$staffId}/hour-overrides/".$later->json('id')),
        ];

        // Assert
        $later->assertCreated()->assertJsonPath('staff_id', $staffId)->assertJsonPath('opens_at', '10:00');
        $earlier->assertCreated()->assertJsonPath('is_open', false)->assertJsonPath('opens_at', null);
        $list->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.starts_on', '2026-10-20')
            ->assertJsonPath('0.ends_on', '2026-10-22')
            ->assertJsonPath('1.starts_on', '2026-11-02')
            ->assertJsonPath('1.break_starts_at', '13:00');
        $foreign->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        foreach ($barberResponses as $response) {
            $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        }
        $this->assertSame(2, $this->overrideCount($owner));
        $this->assertSame(0, $this->overrideCount($foreignOwner));
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function invalidPayloads(): array
    {
        $valid = ['starts_on' => '2026-10-20', 'ends_on' => '2026-10-22', 'is_open' => true, 'opens_at' => '10:00', 'closes_at' => '16:00'];

        return [
            'ends before it starts' => [[...$valid, 'ends_on' => '2026-10-19']],
            'period over 366 days' => [[...$valid, 'ends_on' => '2027-10-22']],
            'opens at closing time' => [[...$valid, 'opens_at' => '16:00']],
            'opens after closing' => [[...$valid, 'opens_at' => '17:00']],
            'break outside the hours' => [[...$valid, 'break_starts_at' => '15:30', 'break_ends_at' => '17:00']],
            'break ending before it starts' => [[...$valid, 'break_starts_at' => '13:00', 'break_ends_at' => '12:00']],
            'break with one time only' => [[...$valid, 'break_starts_at' => '13:00']],
            'date not Y-m-d' => [[...$valid, 'starts_on' => '20/10/2026']],
            'time not H:i' => [[...$valid, 'opens_at' => '10h']],
            'open without hours' => [[...$valid, 'opens_at' => null, 'closes_at' => null]],
            'open without opening time' => [array_diff_key($valid, ['opens_at' => true])],
            'missing is_open' => [array_diff_key($valid, ['is_open' => true])],
        ];
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidPayloads')]
    public function test_validates_the_period_and_hours(array $payload): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $payload);

        // Assert
        $response->assertUnprocessable();
        $this->assertSame(0, $this->overrideCount($owner));
    }

    public function test_closed_period_and_a_full_year_need_no_hours(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", [
            'starts_on' => '2026-10-20',
            'ends_on' => '2027-10-21',
            'is_open' => false,
        ]);

        // Assert
        $response->assertCreated()
            ->assertJsonPath('is_open', false)
            ->assertJsonPath('opens_at', null)
            ->assertJsonPath('closes_at', null);
        $this->assertSame(1, $this->overrideCount($owner));
    }

    public function test_overlapping_periods_are_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        [, $colleagueId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-20', '2026-10-25'))->assertCreated();

        // Act
        $crossingStart = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-15', '2026-10-20'));
        $crossingEnd = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-25', '2026-10-30'));
        $inside = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-22', '2026-10-22'));
        $adjacentBefore = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-15', '2026-10-19'));
        $adjacentAfter = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-26', '2026-10-30'));
        $colleague = $this->postJson("/api/team/staff/{$colleagueId}/hour-overrides", $this->overridePayload('2026-10-20', '2026-10-25'));

        // Assert
        foreach ([$crossingStart, $crossingEnd, $inside] as $response) {
            $response->assertUnprocessable()->assertJsonPath('code', 'HOUR_OVERRIDE_OVERLAP');
        }
        $adjacentBefore->assertCreated();
        $adjacentAfter->assertCreated();
        $colleague->assertCreated();
        $this->assertSame(4, $this->overrideCount($owner));
    }

    public function test_counts_bookings_left_outside_the_new_hours(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        [, $colleagueId] = $this->barberStaff($owner);
        // Outside 10:00–16:00 (break 13:00–14:00): before opening, after closing, in the break, crossing the closing.
        $this->bookingRequest($owner, '2026-10-20', '09:00');
        $this->bookingRequest($owner, '2026-10-21', '16:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-21', '13:00', BookingStatus::Completed, 'Barba');
        $this->bookingRequest($owner, '2026-10-22', '15:30');
        // Not counted: inside the hours, cancelled, another staff, out of the period.
        $this->bookingRequest($owner, '2026-10-20', '10:00');
        $this->bookingRequest($owner, '2026-10-20', '09:00', BookingStatus::Cancelled);
        $this->bookingRequest($owner, '2026-10-20', '09:00', attributes: ['staff_id' => $colleagueId]);
        $this->bookingRequest($owner, '2026-10-23', '09:00');
        $this->actingAsOwner($owner);

        // Act
        $open = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-20', '2026-10-22'));
        $closed = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", [
            'starts_on' => '2026-10-23',
            'ends_on' => '2026-10-23',
            'is_open' => false,
        ]);

        // Assert
        $open->assertCreated()->assertJsonPath('conflicting_bookings', 4);
        $closed->assertCreated()->assertJsonPath('conflicting_bookings', 1);
        $this->assertArrayNotHasKey('client_name', $open->json());
        $this->assertSame(2, $this->overrideCount($owner));
    }

    public function test_delete_restores_the_weekly_hours(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        [, $colleagueId] = $this->barberStaff($owner);
        $foreignOwner = $this->otherUnit($owner);
        $foreignStaffId = $this->ownerStaffId($foreignOwner);
        $foreignOverrideId = $this->overrideFor($foreignOwner, $foreignStaffId, '2026-10-20', '2026-10-22')->id;
        $this->actingAsOwner($owner);
        $overrideId = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-20', '2026-10-22'))->json('id');

        // Act
        $wrongStaff = $this->deleteJson("/api/team/staff/{$colleagueId}/hour-overrides/{$overrideId}");
        $foreignStaff = $this->deleteJson("/api/team/staff/{$foreignStaffId}/hour-overrides/{$foreignOverrideId}");
        $foreignOverride = $this->deleteJson("/api/team/staff/{$staffId}/hour-overrides/{$foreignOverrideId}");
        $afterFailures = $this->overrideCount($owner);
        $deleted = $this->deleteJson("/api/team/staff/{$staffId}/hour-overrides/{$overrideId}");
        $list = $this->getJson("/api/team/staff/{$staffId}/hour-overrides");

        // Assert
        $wrongStaff->assertNotFound();
        $foreignStaff->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $foreignOverride->assertNotFound();
        $this->assertSame(1, $afterFailures);
        $deleted->assertNoContent();
        $list->assertOk()->assertJsonCount(0);
        $this->assertSame(1, $this->overrideCount($foreignOwner));
    }

    public function test_overrides_of_another_tenant_are_ignored(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $foreignOwner = $this->otherUnit($owner);
        $foreignStaffId = $this->ownerStaffId($foreignOwner);
        $this->overrideFor($foreignOwner, $foreignStaffId, '2026-10-20', '2026-10-25');
        $this->actingAsOwner($owner);

        // Act
        $list = $this->getJson("/api/team/staff/{$staffId}/hour-overrides");
        $create = $this->postJson("/api/team/staff/{$staffId}/hour-overrides", $this->overridePayload('2026-10-20', '2026-10-25'));
        $foreignList = $this->getJson("/api/team/staff/{$foreignStaffId}/hour-overrides");

        // Assert
        $list->assertOk()->assertJsonCount(0);
        $create->assertCreated();
        $foreignList->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertSame(1, $this->overrideCount($owner));
        $this->assertSame(1, $this->overrideCount($foreignOwner));
    }

    /** @return array<string, array{string, string}> */
    public static function newRoutes(): array
    {
        return [
            'list' => ['GET', '/api/team/staff/1/hour-overrides'],
            'create' => ['POST', '/api/team/staff/1/hour-overrides'],
            'delete' => ['DELETE', '/api/team/staff/1/hour-overrides/1'],
        ];
    }

    #[DataProvider('newRoutes')]
    public function test_requires_authentication(string $method, string $url): void
    {
        // Arrange
        $owner = $this->barbershop();

        // Act
        $response = $this->json($method, $url, $method === 'POST' ? $this->overridePayload('2026-10-20', '2026-10-22') : []);

        // Assert
        $response->assertUnauthorized();
        $this->assertSame(0, $this->overrideCount($owner));
    }

    /** Open 10:00–16:00 with a 13:00–14:00 break. @return array<string, mixed> */
    private function overridePayload(string $startsOn, string $endsOn): array
    {
        return [
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'is_open' => true,
            'opens_at' => '10:00',
            'closes_at' => '16:00',
            'break_starts_at' => '13:00',
            'break_ends_at' => '14:00',
            'note' => 'Curso',
        ];
    }

    private function overrideFor(User $owner, int $staffId, string $startsOn, string $endsOn): StaffHourOverride
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): StaffHourOverride => StaffHourOverride::query()->create([
            'staff_id' => $staffId,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'is_open' => true,
            'opens_at' => '10:00',
            'closes_at' => '16:00',
        ]));
    }

    private function overrideCount(User $owner): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => StaffHourOverride::query()->count());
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

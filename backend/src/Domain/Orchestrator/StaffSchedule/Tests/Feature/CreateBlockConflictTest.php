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
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CreateBlockConflictTest extends TestCase
{
    use RefreshDatabase;
    use StaffBlocksFixtures;

    public function test_counts_overlapping_bookings(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->bookingRequest($owner, '2026-10-21', '09:30');
        $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-21', '10:30', BookingStatus::Completed, 'Barba');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks", $this->payload());

        // Assert
        $response->assertSuccessful()->assertJsonPath('conflicting_bookings', 3);
        $this->assertSame(1, $this->blockCount($owner));
    }

    public function test_ignores_other_staff_and_non_overlapping(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        [, $otherStaffId] = $this->barberStaff($owner);
        $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Pending, 'Corte', ['staff_id' => $otherStaffId]);
        $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Cancelled);
        $this->bookingRequest($owner, '2026-10-21', '09:00');
        $this->bookingRequest($owner, '2026-10-21', '11:00');
        $this->bookingRequest($owner, '2026-10-22', '10:00');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks", $this->payload());

        // Assert
        $response->assertSuccessful()->assertJsonPath('conflicting_bookings', 0);
        $this->assertSame(1, $this->blockCount($owner));
    }

    public function test_weekly_block_has_null_conflicts(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->bookingRequest($owner, '2026-10-21', '10:00');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks", [...$this->payload(), 'recurrence' => 'weekly', 'weekdays' => [3]]);

        // Assert
        $response->assertSuccessful()->assertJsonPath('conflicting_bookings', null);
        $this->assertSame(1, $this->blockCount($owner));
    }

    public function test_response_has_no_client_data(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->bookingRequest($owner, '2026-10-21', '10:00');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks", $this->payload());

        // Assert
        $response->assertSuccessful();
        $this->assertSame(
            ['id', 'staff_id', 'starts_at', 'ends_at', 'recurrence', 'weekdays', 'note', 'conflicting_bookings'],
            array_keys($response->json()),
        );
        $this->assertStringNotContainsString('Ana Souza', $response->getContent());
        $this->assertStringNotContainsString('11912345678', $response->getContent());
    }

    public function test_booking_of_another_unit_is_not_counted(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $otherOwner = $this->otherUnit($owner);
        // Same staff id on purpose: only the tenant scope can keep it out of the count.
        $this->bookingRequest($otherOwner, '2026-10-21', '10:00', BookingStatus::Pending, 'Corte', ['staff_id' => $staffId]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks", $this->payload());

        // Assert
        $response->assertSuccessful()->assertJsonPath('conflicting_bookings', 0);
    }

    public function test_counts_conflicts_with_a_single_bookings_query(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->bookingRequest($owner, '2026-10-21', '10:00');
        $this->bookingRequest($owner, '2026-10-21', '10:30', BookingStatus::Confirmed, 'Barba');
        $this->actingAsOwner($owner);
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks", $this->payload());

        // Assert
        $response->assertSuccessful()->assertJsonPath('conflicting_bookings', 2);
        $this->assertCount(1, array_filter($queries, fn (string $sql): bool => str_contains($sql, 'booking_requests')));
    }

    private function otherUnit(User $owner): User
    {
        $tenant = Tenant::factory()->create(['organization_id' => $owner->organization_id, 'slug' => 'unit-two']);
        app(CurrentTenant::class)->run($tenant->id, fn () => app(CreateDefaultSettings::class)->handle(new DefaultSettingsData));
        $other = User::factory()->create(['tenant_id' => $tenant->id, 'organization_id' => $owner->organization_id]);
        app(CreateOwnerStaff::class)->handle(new NewOwnerStaffData(tenant_id: $tenant->id, user_id: $other->id, name: $other->name));

        return $other;
    }
}

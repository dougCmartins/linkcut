<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffSchedule\Tests\Concerns\StaffBlocksFixtures;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Team\Actions\CreateOwnerStaff;
use Domain\Team\Data\NewOwnerStaffData;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StaffBlocksIsolationTest extends TestCase
{
    use RefreshDatabase;
    use StaffBlocksFixtures;

    /** A second unit of the same organization, with its own owner and defaults. */
    private function otherUnit(User $owner): User
    {
        $tenant = Tenant::factory()->create(['organization_id' => $owner->organization_id, 'slug' => 'unit-two']);
        app(CurrentTenant::class)->run($tenant->id, fn () => app(CreateDefaultSettings::class)->handle(new DefaultSettingsData));
        $other = User::factory()->create(['tenant_id' => $tenant->id, 'organization_id' => $owner->organization_id]);
        app(CreateOwnerStaff::class)->handle(new NewOwnerStaffData(tenant_id: $tenant->id, user_id: $other->id, name: $other->name));

        return $other;
    }

    public function test_barber_cannot_reach_other_unit_staff(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $staffId);
        $otherOwner = $this->otherUnit($owner);
        [, $foreignId] = $this->barberStaff($otherOwner);
        $block = $this->blockFor($otherOwner, $foreignId);
        $this->actingAsOwner($barber);

        // Act
        $responses = [
            $this->getJson("/api/team/staff/{$foreignId}/blocks"),
            $this->postJson("/api/team/staff/{$foreignId}/blocks", $this->payload()),
            $this->deleteJson("/api/team/staff/{$foreignId}/blocks/{$block->id}"),
            $this->postJson("/api/team/staff/{$foreignId}/blocks/clear", $this->clearPayload()),
        ];

        // Assert
        foreach ($responses as $response) {
            $response->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        }
        $this->assertSame([$block->id], $this->blockIds($otherOwner));
        $this->assertSame([], $this->blockIds($owner));
    }

    public function test_user_with_staff_in_two_units_uses_current_tenant(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffIdA] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $staffIdA);
        $otherOwner = $this->otherUnit($owner);
        // Unit B row: inactive and without permission. A global search (active desc, id desc) would pick unit A's row.
        $staffIdB = app(CurrentTenant::class)->run($otherOwner->tenant_id, function () use ($barber): int {
            $staff = Staff::query()->create(['user_id' => $barber->id, 'name' => $barber->name, 'active' => false]);
            StaffPermission::query()->create(['staff_id' => $staff->id, 'see_prices' => false, 'see_own_commission' => false, 'see_unit_agenda' => false]);

            return (int) $staff->id;
        });
        $barber->forceFill(['tenant_id' => $otherOwner->tenant_id, 'role' => UserRole::Barber])->save();
        $this->actingAsOwner($barber);

        // Act
        $own = $this->postJson("/api/team/staff/{$staffIdB}/blocks", $this->payload());
        $unitA = $this->postJson("/api/team/staff/{$staffIdA}/blocks", $this->payload());

        // Assert
        $own->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $unitA->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertSame([], $this->blockIds($owner));
        $this->assertSame([], $this->blockIds($otherOwner));
    }

    public function test_owner_cannot_reach_other_unit_staff(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $otherOwner = $this->otherUnit($owner);
        [, $foreignId] = $this->barberStaff($otherOwner);
        $block = $this->blockFor($otherOwner, $foreignId);
        $this->actingAsOwner($owner);

        // Act
        $responses = [
            $this->getJson("/api/team/staff/{$foreignId}/blocks"),
            $this->postJson("/api/team/staff/{$foreignId}/blocks", $this->payload()),
            $this->deleteJson("/api/team/staff/{$foreignId}/blocks/{$block->id}"),
            $this->postJson("/api/team/staff/{$foreignId}/blocks/clear", $this->clearPayload()),
        ];

        // Assert
        foreach ($responses as $response) {
            $response->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        }
        $this->assertSame([$block->id], $this->blockIds($otherOwner));
        $this->assertSame([], $this->blockIds($owner));
    }

    public function test_clear_does_not_touch_other_tenant_blocks(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $otherOwner = $this->otherUnit($owner);
        [, $foreignId] = $this->barberStaff($otherOwner);
        $own = $this->blockFor($owner, $staffId);
        $foreign = $this->blockFor($otherOwner, $foreignId);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $this->clearPayload());

        // Assert
        $response->assertOk()->assertJsonPath('removed', 1);
        $this->assertSame([], $this->blockIds($owner));
        $this->assertSame([$foreign->id], $this->blockIds($otherOwner));
        $this->assertNotSame($own->id, $foreign->id);
    }
}

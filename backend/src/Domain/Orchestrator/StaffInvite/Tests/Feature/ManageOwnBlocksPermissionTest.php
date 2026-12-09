<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffInvite\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;
use Tests\TestCase;

final class ManageOwnBlocksPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_to_false(): void
    {
        // Arrange
        Notification::fake();
        [$owner] = $this->ownerWithUnit('a');
        Passport::actingAs($owner);
        $invited = $this->postJson('/api/team/staff', ['name' => 'Invited', 'email' => 'invited@example.com']);
        $staffId = (int) $invited->json('id');

        // Act
        $permission = StaffPermission::query()->where('staff_id', $staffId)->firstOrFail();

        // Assert
        $invited->assertJsonPath('permissions.manage_own_blocks', false);
        $this->assertFalse($permission->manage_own_blocks);
    }

    public function test_owner_toggles_permission(): void
    {
        // Arrange
        [$owner, $tenantA] = $this->ownerWithUnit('a');
        $staffId = $this->staffInUnit($tenantA);
        Passport::actingAs($owner);

        // Act
        $response = $this->patchJson("/api/team/staff/{$staffId}/permissions", ['manage_own_blocks' => true]);

        // Assert
        $response->assertOk();
        $response->assertJsonPath('permissions.manage_own_blocks', true);
        $this->assertTrue(StaffPermission::query()->where('staff_id', $staffId)->firstOrFail()->manage_own_blocks);
    }

    public function test_omitted_field_keeps_current_value(): void
    {
        // Arrange
        [$owner, $tenantA] = $this->ownerWithUnit('a');
        $staffId = $this->staffInUnit($tenantA);
        Passport::actingAs($owner);
        $this->patchJson("/api/team/staff/{$staffId}/permissions", ['manage_own_blocks' => true])->assertOk();

        // Act
        $response = $this->patchJson("/api/team/staff/{$staffId}/permissions", ['see_prices' => true]);

        // Assert
        $response->assertOk();
        $response->assertJsonPath('permissions.see_prices', true);
        $response->assertJsonPath('permissions.manage_own_blocks', true);
        $this->assertTrue(StaffPermission::query()->where('staff_id', $staffId)->firstOrFail()->manage_own_blocks);
    }

    public function test_owner_of_one_unit_cannot_change_permissions_of_another_unit(): void
    {
        // Arrange
        [$ownerA] = $this->ownerWithUnit('a');
        [, $tenantB] = $this->ownerWithUnit('b');
        $staffIdB = $this->staffInUnit($tenantB);
        Passport::actingAs($ownerA);

        // Act
        $response = $this->patchJson("/api/team/staff/{$staffIdB}/permissions", ['manage_own_blocks' => true]);

        // Assert
        $response->assertNotFound();
        $this->assertFalse(StaffPermission::query()->where('staff_id', $staffIdB)->firstOrFail()->manage_own_blocks);
    }

    /** @return array{0: User, 1: Tenant} */
    private function ownerWithUnit(string $key): array
    {
        $organization = Organization::factory()->create(['slug' => "marca-{$key}", 'name' => "Marca {$key}"]);
        $tenant = Tenant::factory()->create([
            'organization_id' => $organization->id,
            'is_main' => true,
            'slug' => "marca-{$key}",
            'name' => "Marca {$key}",
        ]);
        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'organization_id' => $organization->id,
            'role' => UserRole::Owner,
        ]);
        $organization->update(['owner_user_id' => $owner->id]);

        return [$owner, $tenant];
    }

    private function staffInUnit(Tenant $tenant): int
    {
        return app(CurrentTenant::class)->run($tenant->id, function (): int {
            $staff = Staff::query()->create(['user_id' => null, 'name' => 'Barber', 'active' => true]);
            StaffPermission::query()->create(['staff_id' => $staff->id]);

            return (int) $staff->id;
        });
    }
}

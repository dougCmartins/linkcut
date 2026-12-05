<?php

declare(strict_types=1);

namespace Domain\Orchestrator\SignIn\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** On a unit's own sign-in page, the owner of its brand also gets in (every unit is hers); nobody else does. */
final class BrandOwnerLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_brand_owner_signs_in_on_a_branch_page_and_others_still_cannot(): void
    {
        // Arrange
        $brand = Organization::factory()->create(['slug' => 'corte-fino']);
        $main = Tenant::factory()->create(['organization_id' => $brand->id, 'is_main' => true, 'slug' => 'corte-fino']);
        Tenant::factory()->create(['organization_id' => $brand->id, 'is_main' => false, 'slug' => 'corte-fino-paulista']);
        $owner = User::factory()->create(['tenant_id' => $main->id, 'organization_id' => $brand->id, 'role' => UserRole::Owner]);
        $mainBarber = User::factory()->create(['tenant_id' => $main->id, 'organization_id' => $brand->id, 'role' => UserRole::Barber]);
        $otherOwner = User::factory()->create();

        // Act
        $ownerOnBranch = $this->postJson('/api/login', ['email' => $owner->email, 'password' => 'password', 'slug' => 'corte-fino-paulista']);
        $barberOnBranch = $this->postJson('/api/login', ['email' => $mainBarber->email, 'password' => 'password', 'slug' => 'corte-fino-paulista']);
        $strangerOnBranch = $this->postJson('/api/login', ['email' => $otherOwner->email, 'password' => 'password', 'slug' => 'corte-fino-paulista']);
        $ownerWrongPassword = $this->postJson('/api/login', ['email' => $owner->email, 'password' => 'wrong-password', 'slug' => 'corte-fino-paulista']);

        // Assert
        $ownerOnBranch->assertCreated()->assertJsonStructure(['challenge_id']);
        foreach ([$barberOnBranch, $strangerOnBranch, $ownerWrongPassword] as $refused) {
            $refused->assertUnauthorized()->assertJsonPath('code', 'INVALID_CREDENTIALS');
        }
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tenant\Tests\Feature;

use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OnboardingOwnerOnlyTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_barber_cannot_complete_the_onboarding(): void
    {
        // Arrange
        $owner = $this->barbershop();
        Tenant::query()->whereKey($owner->tenant_id)->update(['onboarded_at' => null]);
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson('/api/tenant/onboarding/complete');

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertNull(Tenant::query()->findOrFail($owner->tenant_id)->onboarded_at);
    }

    public function test_owner_completes_the_onboarding(): void
    {
        // Arrange
        $owner = $this->barbershop();
        Tenant::query()->whereKey($owner->tenant_id)->update(['onboarded_at' => null]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/tenant/onboarding/complete');

        // Assert
        $response->assertCreated()->assertJsonPath('onboarded', true);
        $this->assertNotNull(Tenant::query()->findOrFail($owner->tenant_id)->onboarded_at);
    }

    public function test_onboarding_requires_a_session(): void
    {
        // Arrange
        $owner = $this->barbershop();
        Tenant::query()->whereKey($owner->tenant_id)->update(['onboarded_at' => null]);

        // Act
        $response = $this->postJson('/api/tenant/onboarding/complete');

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        $this->assertNull(Tenant::query()->findOrFail($owner->tenant_id)->onboarded_at);
    }
}

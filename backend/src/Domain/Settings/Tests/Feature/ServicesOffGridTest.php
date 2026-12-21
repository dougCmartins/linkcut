<?php

declare(strict_types=1);

namespace Domain\Settings\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Settings\Models\BookingSettings;
use Domain\Settings\Models\Service;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

final class ServicesOffGridTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsBarber(): User
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        return $user;
    }

    private function createService(int $tenantId, string $name, int $minutes): Service
    {
        return app(CurrentTenant::class)->run($tenantId, fn (): Service => Service::query()->create([
            'name' => $name,
            'duration_minutes' => $minutes,
            'price_in_cents' => 5000,
            'cost_in_cents' => 0,
            'position' => 0,
        ]));
    }

    /** @return list<int> */
    private function offGrid(): array
    {
        return $this->getJson('/api/settings')->assertOk()->json('schedule.services_off_grid');
    }

    public function test_lists_services_not_multiple_of_the_interval(): void
    {
        // Arrange
        $user = $this->actingAsBarber();
        $tenantId = (int) $user->tenant_id;
        BookingSettings::withoutTenantScope()->where('tenant_id', $tenantId)->update(['slot_interval_minutes' => 30]);
        $onGrid = $this->createService($tenantId, 'Corte', 60);
        $offGrid = $this->createService($tenantId, 'Barba', 45);

        // Act
        $listed = $this->offGrid();
        Service::withoutTenantScope()->where('tenant_id', $tenantId)->update(['duration_minutes' => 30]);
        $afterFix = $this->offGrid();

        // Assert
        $this->assertContains($offGrid->id, $listed);
        $this->assertNotContains($onGrid->id, $listed);
        $this->assertSame([], $afterFix);
    }

    public function test_is_tenant_scoped(): void
    {
        // Arrange
        $user = $this->actingAsBarber();
        BookingSettings::withoutTenantScope()->where('tenant_id', $user->tenant_id)->update(['slot_interval_minutes' => 30]);
        $own = $this->createService((int) $user->tenant_id, 'Proprio', 45);
        $foreign = $this->createService((int) Tenant::factory()->create()->id, 'Alheio', 45);

        // Act
        $listed = $this->offGrid();

        // Assert
        $this->assertContains($own->id, $listed);
        $this->assertNotContains($foreign->id, $listed);
    }
}

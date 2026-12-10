<?php

declare(strict_types=1);

namespace Domain\Settings\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Settings\Models\Service;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

final class CloneUnitSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_copies_available_weekdays(): void
    {
        // Arrange
        $organization = Organization::factory()->create(['slug' => 'marca-demo', 'name' => 'Marca Demo']);
        $main = Tenant::factory()->create(['organization_id' => $organization->id, 'is_main' => true, 'slug' => 'marca-demo', 'name' => 'Marca Demo']);
        $user = User::factory()->create(['tenant_id' => $main->id, 'organization_id' => $organization->id]);
        $organization->update(['owner_user_id' => $user->id]);
        app(CurrentTenant::class)->run($main->id, function (): void {
            app(CreateDefaultSettings::class)->handle(new DefaultSettingsData(name: 'Marca Demo'));
            Service::query()->where('name', 'Corte')->update(['available_weekdays' => json_encode([1, 3, 5])]);
        });
        Passport::actingAs($user);

        // Act
        $response = $this->postJson('/api/organization/units', [
            'name' => 'Filial Copy',
            'slug' => 'filial-copy',
            'copy_settings' => true,
            'address' => [
                'zip_code' => '01304001', 'street' => 'Rua Augusta', 'number' => '100', 'complement' => null,
                'district' => 'Consolação', 'city' => 'São Paulo', 'state' => 'SP', 'latitude' => -23.5578, 'longitude' => -46.6609,
            ],
        ]);

        // Assert
        $response->assertCreated();
        app(CurrentTenant::class)->run((int) $response->json('id'), function (): void {
            $this->assertSame([1, 3, 5], Service::query()->where('name', 'Corte')->value('available_weekdays'));
            $this->assertNull(Service::query()->where('name', 'Barba')->value('available_weekdays'));
        });
    }
}

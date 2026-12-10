<?php

declare(strict_types=1);

namespace Domain\Settings\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Settings\Models\Service;
use Domain\Settings\Tests\Concerns\SettingsPayloads;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ServiceWeekdaysTest extends TestCase
{
    use RefreshDatabase;
    use SettingsPayloads;

    private function actingAsBarber(): User
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        return $user;
    }

    /** @return array<string, mixed> */
    private function servicePayload(mixed $weekdays): array
    {
        return $this->schedulePayload(['services' => [
            ['id' => null, 'name' => 'Corte', 'duration_minutes' => 45, 'price_in_cents' => 5000, 'cost_in_cents' => 600, 'available_weekdays' => $weekdays],
        ]]);
    }

    public function test_owner_saves_weekdays(): void
    {
        // Arrange
        $this->actingAsBarber();

        // Act
        $response = $this->putJson('/api/settings/schedule', $this->servicePayload([1, 3, 5]));
        $read = $this->getJson('/api/settings');

        // Assert
        $response->assertOk()->assertJsonPath('services.0.available_weekdays', [1, 3, 5]);
        $read->assertJsonPath('schedule.services.0.available_weekdays', [1, 3, 5]);
        $this->assertSame([1, 3, 5], Service::withoutTenantScope()->where('name', 'Corte')->first()->available_weekdays);
    }

    public function test_null_means_every_day(): void
    {
        // Arrange
        $this->actingAsBarber();
        $this->putJson('/api/settings/schedule', $this->servicePayload([2]))->assertOk();

        // Act
        $response = $this->putJson('/api/settings/schedule', $this->servicePayload(null));

        // Assert
        $response->assertOk()->assertJsonPath('services.0.available_weekdays', null);
        $this->assertNull(Service::withoutTenantScope()->where('name', 'Corte')->first()->available_weekdays);
    }

    /** @return array<string, array{0: mixed}> */
    public static function invalidWeekdays(): array
    {
        return [
            'above range' => [[7]],
            'below range' => [[-1]],
            'repeated' => [[1, 1]],
            'empty' => [[]],
            'not integer' => [['x']],
        ];
    }

    #[DataProvider('invalidWeekdays')]
    public function test_validates_weekdays(mixed $weekdays): void
    {
        // Arrange
        $this->actingAsBarber();

        // Act
        $response = $this->putJson('/api/settings/schedule', $this->servicePayload($weekdays));

        // Assert
        $response->assertUnprocessable();
        $this->assertNotEmpty(array_filter(array_keys($response->json('errors')), fn (string $key): bool => str_starts_with($key, 'services.0.available_weekdays')));
    }

    public function test_public_service_has_no_cost(): void
    {
        // Arrange
        $user = $this->actingAsBarber();
        $this->putJson('/api/settings/schedule', $this->servicePayload([2]))->assertOk();
        $slug = Tenant::query()->whereKey($user->tenant_id)->value('slug');

        // Act
        $response = $this->getJson("/api/public/{$slug}/booking-options");

        // Assert
        $response->assertOk()->assertJsonPath('services.0.available_weekdays', [2]);
        $this->assertStringNotContainsString('cost_in_cents', $response->getContent());
    }
}

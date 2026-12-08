<?php

declare(strict_types=1);

namespace Domain\Settings\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\BookingSettings;
use Domain\Settings\Models\BusinessHour;
use Domain\Settings\Models\Image;
use Domain\Settings\Models\PortfolioSettings;
use Domain\Settings\Models\ProfileSettings;
use Domain\Settings\Models\Service;
use Domain\Settings\Models\ThemeSettings;
use Domain\Settings\Tests\Concerns\SettingsPayloads;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class SettingsOwnerOnlyTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use SettingsPayloads;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(Image::DISK);
    }

    /** @return array<string, array{0: string, 1: string, 2: int}> */
    public static function writeRoutes(): array
    {
        return [
            'profile' => ['PUT', '/api/settings/profile', 200],
            'portfolio' => ['PUT', '/api/settings/portfolio', 200],
            'schedule' => ['PUT', '/api/settings/schedule', 200],
            'theme' => ['PUT', '/api/settings/theme', 200],
            'images' => ['POST', '/api/settings/images', 201],
        ];
    }

    private function send(string $method, string $uri): TestResponse
    {
        if ($method === 'POST') {
            $image = imagecreatetruecolor(20, 20);
            $path = tempnam(sys_get_temp_dir(), 'png');
            imagepng($image, $path);
            $file = new UploadedFile($path, 'foto.png', 'image/png', null, true);

            return $this->post($uri, ['file' => $file], ['Accept' => 'application/json']);
        }
        $payload = match ($uri) {
            '/api/settings/profile' => $this->profilePayload(['name' => 'Novo Nome']),
            '/api/settings/portfolio' => $this->portfolioPayload(['quote' => 'Nova frase.']),
            '/api/settings/schedule' => $this->schedulePayload(['slot_interval_minutes' => 15]),
            default => $this->themePayload(['palette' => 'forest']),
        };

        return $this->putJson($uri, $payload);
    }

    /** @return array<string, mixed> */
    private function snapshot(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            'profile' => ProfileSettings::query()->first()?->toArray(),
            'theme' => ThemeSettings::query()->first()?->toArray(),
            'portfolio' => PortfolioSettings::query()->first()?->toArray(),
            'services' => Service::query()->get()->toArray(),
            'booking' => BookingSettings::query()->first()?->toArray(),
            'hours' => BusinessHour::query()->get()->toArray(),
            'images' => Image::query()->count(),
        ]);
    }

    /** @dataProvider writeRoutes */
    #[DataProvider('writeRoutes')]
    public function test_barber_cannot_write_any_settings_tab_and_nothing_changes(string $method, string $uri): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $before = $this->snapshot($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->send($method, $uri);

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertSame($before, $this->snapshot($owner));
    }

    /** @dataProvider writeRoutes */
    #[DataProvider('writeRoutes')]
    public function test_owner_still_writes_every_settings_tab(string $method, string $uri, int $status): void
    {
        // Arrange
        $owner = $this->barbershop();
        $before = $this->snapshot($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->send($method, $uri);

        // Assert
        $response->assertStatus($status);
        $this->assertNotSame($before, $this->snapshot($owner));
    }

    #[DataProvider('writeRoutes')]
    public function test_write_routes_require_a_session(string $method, string $uri): void
    {
        // Arrange
        $this->barbershop();

        // Act
        $response = $this->send($method, $uri);

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_barber_still_reads_the_settings(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->getJson('/api/settings');

        // Assert
        $response->assertOk();
    }
}

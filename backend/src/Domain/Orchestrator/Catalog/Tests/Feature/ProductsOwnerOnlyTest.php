<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Catalog\Tests\Feature;

use Domain\Catalog\Models\Product;
use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Image;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Writing the product showcase belongs to the owner; the team only reads it. */
final class ProductsOwnerOnlyTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
        Storage::fake(Image::DISK);
    }

    /** @return array<string, array{0: string, 1: int}> */
    public static function writeRoutes(): array
    {
        return [
            'store' => ['store', 201],
            'update' => ['update', 200],
            'order' => ['order', 200],
            'destroy' => ['destroy', 204],
        ];
    }

    /** @param list<int> $ids */
    private function send(string $route, array $ids): TestResponse
    {
        return match ($route) {
            'store' => $this->postJson('/api/products', ['name' => 'Novo', 'price_in_cents' => 1000]),
            'update' => $this->putJson("/api/products/{$ids[0]}", ['name' => 'Trocado', 'price_in_cents' => 2000, 'is_active' => false]),
            'order' => $this->putJson('/api/products/order', ['ids' => array_reverse($ids)]),
            default => $this->deleteJson("/api/products/{$ids[0]}"),
        };
    }

    /** @return list<int> */
    private function seedProducts(User $owner): array
    {
        $this->actingAsOwner($owner);
        $ids = [
            $this->postJson('/api/products', ['name' => 'Pomada', 'price_in_cents' => 4500])->json('id'),
            $this->postJson('/api/products', ['name' => 'Óleo', 'price_in_cents' => 3200])->json('id'),
        ];
        $this->app['auth']->forgetGuards();

        return $ids;
    }

    /** @return array<int, array<string, mixed>> */
    private function snapshot(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => Product::query()->orderBy('id')->get()->toArray());
    }

    #[DataProvider('writeRoutes')]
    public function test_barber_cannot_write_products_and_nothing_changes(string $route): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $ids = $this->seedProducts($owner);
        $before = $this->snapshot($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->send($route, $ids);

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertSame($before, $this->snapshot($owner));
    }

    #[DataProvider('writeRoutes')]
    public function test_write_routes_require_a_session(string $route): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ids = $this->seedProducts($owner);

        // Act
        $response = $this->send($route, $ids);

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    #[DataProvider('writeRoutes')]
    public function test_owner_still_manages_products_and_barber_still_lists(string $route, int $status): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $ids = $this->seedProducts($owner);
        $before = $this->snapshot($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->send($route, $ids);
        $this->app['auth']->forgetGuards();
        $this->actingAsOwner($barber);
        $listed = $this->getJson('/api/products');

        // Assert
        $response->assertStatus($status);
        $this->assertNotSame($before, $this->snapshot($owner));
        $listed->assertOk();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Finance\Tests\Feature;

use Domain\Finance\Models\FixedExpense;
use Domain\Finance\Models\OneOffExpense;
use Domain\Finance\Tests\Concerns\FinanceFixtures;
use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Expenses are the owner's: the team reads no value and writes nothing. */
final class ExpensesOwnerOnlyTest extends TestCase
{
    use FinanceFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelToLocal('2026-10-15 22:30');
    }

    /** @return array<string, array{0: string, 1: string, 2: int}> */
    public static function writeRoutes(): array
    {
        return [
            'fixed store' => ['POST', 'fixed-expenses', 201],
            'fixed update' => ['PUT', 'fixed-expenses/{fixed}', 200],
            'fixed destroy' => ['DELETE', 'fixed-expenses/{fixed}', 204],
            'fixed restore' => ['POST', 'fixed-expenses/{removedFixed}/restore', 201],
            'one-off store' => ['POST', 'one-off-expenses', 201],
            'one-off update' => ['PUT', 'one-off-expenses/{oneOff}', 200],
            'one-off destroy' => ['DELETE', 'one-off-expenses/{oneOff}', 204],
            'one-off restore' => ['POST', 'one-off-expenses/{removedOneOff}/restore', 201],
        ];
    }

    /** @param array<string, int> $ids */
    private function send(string $method, string $path, array $ids): TestResponse
    {
        $uri = '/api/finance/'.str_replace(array_map(fn (string $k): string => '{'.$k.'}', array_keys($ids)), array_values($ids), $path);
        $body = str_starts_with($path, 'fixed-expenses')
            ? ['name' => 'Trocado', 'amount_in_cents' => 999, 'due_day' => 9]
            : ['description' => 'Trocado', 'amount_in_cents' => 999, 'date' => '2026-10-09'];

        return $this->json($method, $uri, $method === 'DELETE' || str_ends_with($path, '/restore') ? [] : $body);
    }

    /** @return array<string, int> */
    private function seedExpenses(User $owner): array
    {
        $this->actingAsOwner($owner);
        $fixed = $this->postJson('/api/finance/fixed-expenses', ['name' => 'Aluguel', 'amount_in_cents' => 150_000, 'due_day' => 5])->json('id');
        $removedFixed = $this->postJson('/api/finance/fixed-expenses', ['name' => 'Luz', 'amount_in_cents' => 30_000, 'due_day' => 8])->json('id');
        $oneOff = $this->postJson('/api/finance/one-off-expenses', ['description' => 'Lâminas', 'amount_in_cents' => 2100, 'date' => '2026-10-02'])->json('id');
        $removedOneOff = $this->postJson('/api/finance/one-off-expenses', ['description' => 'Toalhas', 'amount_in_cents' => 8500, 'date' => '2026-10-12'])->json('id');
        $this->deleteJson("/api/finance/fixed-expenses/{$removedFixed}")->assertNoContent();
        $this->deleteJson("/api/finance/one-off-expenses/{$removedOneOff}")->assertNoContent();
        $this->app['auth']->forgetGuards();

        return compact('fixed', 'removedFixed', 'oneOff', 'removedOneOff');
    }

    /** @return array<string, mixed> */
    private function snapshot(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            'fixed' => FixedExpense::withTrashed()->orderBy('id')->get()->toArray(),
            'one_off' => OneOffExpense::withTrashed()->orderBy('id')->get()->toArray(),
        ]);
    }

    public function test_barber_cannot_list_the_expenses(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->seedExpenses($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->getJson('/api/finance/expenses');

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $response->assertJsonMissingPath('fixed')->assertJsonMissingPath('one_off');
        $this->assertStringNotContainsString('150000', (string) $response->getContent());
    }

    #[DataProvider('writeRoutes')]
    public function test_barber_cannot_write_any_expense_and_nothing_changes(string $method, string $path): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $ids = $this->seedExpenses($owner);
        $before = $this->snapshot($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->send($method, $path, $ids);

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertSame($before, $this->snapshot($owner));
    }

    #[DataProvider('writeRoutes')]
    public function test_write_routes_require_a_session(string $method, string $path): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ids = $this->seedExpenses($owner);

        // Act
        $response = $this->send($method, $path, $ids);

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    #[DataProvider('writeRoutes')]
    public function test_owner_keeps_full_access_to_the_expenses(string $method, string $path, int $status): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ids = $this->seedExpenses($owner);
        $before = $this->snapshot($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->send($method, $path, $ids);
        $listed = $this->getJson('/api/finance/expenses');

        // Assert
        $response->assertStatus($status);
        $this->assertNotSame($before, $this->snapshot($owner));
        $listed->assertOk();
    }
}

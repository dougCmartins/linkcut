<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Feature;

use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Finance\Models\OneOffExpense;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CashierPermissionTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    /** @param array<string, mixed> $payload */
    #[DataProvider('routes')]
    public function test_team_barber_is_refused_on_every_route(string $method, string $uri, array $payload): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        Passport::actingAs($barber);
        DB::enableQueryLog();

        // Act
        $response = $this->json($method, $uri, $payload);

        // Assert — nothing of the cash register is read or written
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $touched = preg_grep('/cash_sessions|cash_movements|tab_payments|one_off_expenses/', array_column(DB::getQueryLog(), 'query'));
        $this->assertSame([], array_values($touched));
        $written = app(CurrentTenant::class)->run($owner->tenant_id, static fn (): array => [
            CashSession::query()->count(),
            CashMovement::query()->count(),
            OneOffExpense::query()->count(),
        ]);
        $this->assertSame([0, 0, 0], $written);
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('routes')]
    public function test_routes_require_authentication(string $method, string $uri, array $payload): void
    {
        // Act
        $response = $this->json($method, $uri, $payload);

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    /** @return array<string, array{0: string, 1: string, 2: array<string, mixed>}> */
    public static function routes(): array
    {
        return [
            'current' => ['GET', '/api/cashier/current', []],
            'open' => ['POST', '/api/cashier/sessions', ['opening_in_cents' => 1_000]],
            'add movement' => ['POST', '/api/cashier/current/movements', ['kind' => 'expense', 'amount_in_cents' => 500, 'description' => 'Coffee']],
            'remove movement' => ['DELETE', '/api/cashier/current/movements/1', []],
            'include unassigned' => ['POST', '/api/cashier/current/include-unassigned', []],
            'close' => ['POST', '/api/cashier/current/close', ['counted_in_cents' => 1_000]],
            'reopen' => ['POST', '/api/cashier/sessions/1/reopen', []],
            'history' => ['GET', '/api/cashier/sessions?from=2026-12-01&to=2026-12-31', []],
            'detail' => ['GET', '/api/cashier/sessions/1', []],
            'movements' => ['GET', '/api/cashier/movements?from=2026-12-01&to=2026-12-31', []],
        ];
    }
}

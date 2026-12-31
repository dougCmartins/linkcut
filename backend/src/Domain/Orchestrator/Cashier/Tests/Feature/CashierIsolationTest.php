<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CashierIsolationTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_current_never_shows_another_tenant(): void
    {
        // Arrange — B has a closed session that left money and an open one with a movement
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
        $ownerA = $this->barbershop();
        $ownerB = $this->barbershop('bruno');
        $foreignOpenId = app(CurrentTenant::class)->run($ownerB->tenant_id, function (): int {
            $this->cashSession('2026-12-26', ['status' => CashSessionStatus::Closed, 'open_guard' => null, 'carry_over_in_cents' => 2_000]);
            $open = $this->cashSession('2026-12-26');
            CashMovement::query()->create([
                'cash_session_id' => $open->id,
                'kind' => CashMovementKind::Supply,
                'amount_in_cents' => 700,
                'occurred_on' => '2026-12-26',
                'created_by' => 1,
            ]);

            return (int) $open->id;
        });
        $this->actingAsOwner($ownerA);

        // Act
        $without = $this->getJson('/api/cashier/current');
        $ownId = app(CurrentTenant::class)->run($ownerA->tenant_id, fn (): int => (int) $this->cashSession('2026-12-26')->id);
        app(CurrentTenant::class)->run($ownerB->tenant_id, function () use ($ownId, $foreignOpenId): void {
            $tab = Tab::query()->create(['client_name' => 'Bia', 'status' => TabStatus::Open, 'date' => '2026-12-26']);
            foreach ([$ownId, $foreignOpenId, null] as $sessionId) {
                TabPayment::query()->create([
                    'tab_id' => $tab->id,
                    'method' => PaymentMethod::Cash,
                    'amount_in_cents' => 9_000,
                    'cash_session_id' => $sessionId,
                ]);
            }
        });
        $with = $this->getJson('/api/cashier/current');

        // Assert
        $without->assertSuccessful()->assertExactJson(['today' => '2026-12-26', 'session' => null, 'suggested_opening_in_cents' => 0, 'unassigned' => ['total_in_cents' => 0, 'count' => 0]]);
        $with->assertSuccessful()
            ->assertJsonPath('session.id', $ownId)
            ->assertJsonPath('session.cash_sales_in_cents', 0)
            ->assertJsonPath('session.supplies_in_cents', 0)
            ->assertJsonPath('session.movements', [])
            ->assertJsonPath('suggested_opening_in_cents', 0)
            ->assertJsonPath('unassigned', ['total_in_cents' => 0, 'count' => 0]);
    }

    public function test_including_unassigned_cash_keeps_the_other_tenant_out(): void
    {
        // Arrange — each unit has an open session and one cash sale outside it
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
        $ownerA = $this->barbershop();
        $ownerB = $this->barbershop('bruno');
        foreach ([$ownerA, $ownerB] as $owner) {
            app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
                $this->cashSession('2026-12-26');
                $tab = Tab::query()->create(['client_name' => 'Bia', 'status' => TabStatus::Open, 'date' => '2026-12-26']);
                TabPayment::query()->create(['tab_id' => $tab->id, 'method' => PaymentMethod::Cash, 'amount_in_cents' => 9_000]);
            });
        }
        $this->actingAsOwner($ownerB);
        $beforeForB = $this->getJson('/api/cashier/current');

        // Act
        $this->actingAsOwner($ownerA);
        $included = $this->postJson('/api/cashier/current/include-unassigned');
        $this->actingAsOwner($ownerB);
        $afterForB = $this->getJson('/api/cashier/current');

        // Assert — B still has its own cash outside its own session
        $included->assertSuccessful()->assertJsonPath('session.cash_sales_in_cents', 9_000);
        $beforeForB->assertSuccessful()->assertJsonPath('unassigned', ['total_in_cents' => 9_000, 'count' => 1]);
        $afterForB->assertSuccessful()->assertExactJson($beforeForB->json());
    }

    public function test_other_tenant_session_and_movement_are_not_found(): void
    {
        // Arrange — A has an open session; B a closed one with a movement
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
        $ownerA = $this->barbershop();
        $ownerB = $this->barbershop('bruno');
        app(CurrentTenant::class)->run($ownerA->tenant_id, fn () => $this->cashSession('2026-12-26'));
        [$foreignSessionId, $foreignMovementId] = $this->closedSessionWithMovement($ownerB);
        $before = $this->rowsOf($ownerB);
        $this->actingAsOwner($ownerA);

        // Act
        $detail = $this->getJson("/api/cashier/sessions/{$foreignSessionId}");
        $reopening = $this->postJson("/api/cashier/sessions/{$foreignSessionId}/reopen");
        $removal = $this->deleteJson("/api/cashier/current/movements/{$foreignMovementId}");

        // Assert — B stays as it was
        $detail->assertNotFound()->assertJsonPath('code', 'CASH_SESSION_NOT_FOUND');
        $reopening->assertNotFound()->assertJsonPath('code', 'CASH_SESSION_NOT_FOUND');
        $removal->assertNotFound()->assertJsonPath('code', 'CASH_MOVEMENT_NOT_FOUND');
        $this->assertSame($before, $this->rowsOf($ownerB));
    }

    public function test_lists_never_show_another_tenant(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
        $ownerA = $this->barbershop();
        $ownerB = $this->barbershop('bruno');
        [$ownSessionId, $ownMovementId] = $this->closedSessionWithMovement($ownerA);
        $this->closedSessionWithMovement($ownerB);
        $this->actingAsOwner($ownerA);

        // Act
        $history = $this->getJson('/api/cashier/sessions?from=2026-12-01&to=2026-12-31');
        $movements = $this->getJson('/api/cashier/movements?from=2026-12-01&to=2026-12-31');

        // Assert
        $history->assertSuccessful()->assertJsonPath('items.0.supplies_in_cents', 700);
        $this->assertSame([$ownSessionId], array_column($history->json('items'), 'id'));
        $movements->assertSuccessful()->assertJsonPath('totals.0', ['kind' => 'supply', 'total_in_cents' => 700]);
        $this->assertSame([$ownMovementId], array_column($movements->json('items'), 'id'));
    }

    /** @return array{0: int, 1: int} the session and its movement */
    private function closedSessionWithMovement(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function (): array {
            $session = $this->cashSession('2026-12-26', [
                'status' => CashSessionStatus::Closed,
                'open_guard' => null,
                'closed_at' => now(),
                'closed_by' => 1,
                'expected_in_cents' => 700,
                'counted_in_cents' => 700,
                'difference_in_cents' => 0,
                'carry_over_in_cents' => 0,
            ]);
            $movement = CashMovement::query()->create([
                'cash_session_id' => $session->id,
                'kind' => CashMovementKind::Supply,
                'amount_in_cents' => 700,
                'occurred_on' => '2026-12-26',
                'created_by' => 1,
            ]);

            return [(int) $session->id, (int) $movement->id];
        });
    }

    /** @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>} */
    private function rowsOf(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, static fn (): array => [
            CashSession::query()->get()->toArray(),
            CashMovement::query()->get()->toArray(),
        ]);
    }
}

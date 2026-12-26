<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashMovement;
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
            foreach ([$ownId, $foreignOpenId] as $sessionId) {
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
        $without->assertSuccessful()->assertExactJson(['today' => '2026-12-26', 'session' => null, 'suggested_opening_in_cents' => 0]);
        $with->assertSuccessful()
            ->assertJsonPath('session.id', $ownId)
            ->assertJsonPath('session.cash_sales_in_cents', 0)
            ->assertJsonPath('session.supplies_in_cents', 0)
            ->assertJsonPath('session.movements', [])
            ->assertJsonPath('suggested_opening_in_cents', 0);
    }

    public function test_other_tenant_movement_is_not_found(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
        $ownerA = $this->barbershop();
        $ownerB = $this->barbershop('bruno');
        app(CurrentTenant::class)->run($ownerA->tenant_id, fn () => $this->cashSession('2026-12-26'));
        $foreignId = app(CurrentTenant::class)->run($ownerB->tenant_id, fn (): int => (int) CashMovement::query()->create([
            'cash_session_id' => $this->cashSession('2026-12-26')->id,
            'kind' => CashMovementKind::Supply,
            'amount_in_cents' => 700,
            'occurred_on' => '2026-12-26',
            'created_by' => 1,
        ])->id);
        $this->actingAsOwner($ownerA);

        // Act
        $response = $this->deleteJson("/api/cashier/current/movements/{$foreignId}");

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'CASH_MOVEMENT_NOT_FOUND');
        $left = app(CurrentTenant::class)->run($ownerB->tenant_id, static fn (): array => CashMovement::query()->pluck('id')->all());
        $this->assertSame([$foreignId], $left);
    }
}

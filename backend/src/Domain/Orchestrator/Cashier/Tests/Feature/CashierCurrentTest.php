<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CashierCurrentTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
    }

    public function test_without_session_suggests_the_last_carry_over(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $never = $this->getJson('/api/cashier/current');
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $this->cashSession('2026-12-25', ['status' => CashSessionStatus::Closed, 'open_guard' => null, 'carry_over_in_cents' => 3_000]);
            // Higher id, older date: the id decides.
            $this->cashSession('2026-12-20', ['status' => CashSessionStatus::Closed, 'open_guard' => null, 'carry_over_in_cents' => 1_200]);
        });
        $afterTwo = $this->getJson('/api/cashier/current');

        // Assert
        $never->assertSuccessful()->assertExactJson(['today' => '2026-12-26', 'session' => null, 'suggested_opening_in_cents' => 0]);
        $afterTwo->assertSuccessful()->assertExactJson(['today' => '2026-12-26', 'session' => null, 'suggested_opening_in_cents' => 1_200]);
    }

    public function test_open_session_shows_summary_and_movements(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $firstStaffId] = $this->barberStaff($owner);
        [, $secondStaffId] = $this->barberStaff($owner);
        $ids = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($firstStaffId, $secondStaffId): array {
            $session = $this->cashSession('2026-12-26', ['opening_in_cents' => 10_000]);
            $this->payment(PaymentMethod::Cash, 1_000, $session->id);

            return [
                $this->movement($session->id, CashMovementKind::Supply, 2_000),
                $this->movement($session->id, CashMovementKind::Withdrawal, 500),
                $this->movement($session->id, CashMovementKind::Expense, 300, description: 'Coffee'),
                $this->movement($session->id, CashMovementKind::Advance, 700, staffId: $firstStaffId),
                $this->movement($session->id, CashMovementKind::Advance, 100, staffId: $secondStaffId),
            ];
        });
        $this->actingAsOwner($owner);
        DB::enableQueryLog();

        // Act
        $response = $this->getJson('/api/cashier/current');

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('session.is_from_previous_day', false)
            ->assertJsonPath('session.opening_in_cents', 10_000)
            ->assertJsonPath('session.cash_sales_in_cents', 1_000)
            ->assertJsonPath('session.supplies_in_cents', 2_000)
            ->assertJsonPath('session.withdrawals_in_cents', 500)
            ->assertJsonPath('session.expenses_in_cents', 300)
            ->assertJsonPath('session.advances_in_cents', 800)
            ->assertJsonPath('session.expected_in_cents', 11_400)
            ->assertJsonPath('session.movements.0.staff_name', 'Barber')
            ->assertJsonPath('session.movements.1.staff_name', 'Barber')
            ->assertJsonPath('session.movements.2.description', 'Coffee')
            ->assertJsonPath('session.movements.2.kind', 'expense');
        $this->assertSame(array_reverse($ids), array_column($response->json('session.movements'), 'id'));
        $nameQueries = array_filter(
            array_column(DB::getQueryLog(), 'query'),
            static fn (string $sql): bool => str_contains($sql, 'from "staff"') && str_contains($sql, '"id" in'),
        );
        $this->assertCount(1, $nameQueries);
    }

    public function test_session_left_open_overnight_is_flagged(): void
    {
        // Arrange
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => $this->cashSession('2026-12-25'));
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/cashier/current');

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('session.business_date', '2026-12-25')
            ->assertJsonPath('session.is_from_previous_day', true);
    }

    public function test_cash_payments_of_the_session_enter_the_expected_balance(): void
    {
        // Arrange
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $session = $this->cashSession('2026-12-26', ['opening_in_cents' => 10_000]);
            $this->payment(PaymentMethod::Cash, 1_500, $session->id);
            $this->payment(PaymentMethod::Cash, 2_500, $session->id);
            $this->payment(PaymentMethod::Pix, 900, $session->id);
            $this->payment(PaymentMethod::Cash, 300, $session->id + 1);
            $this->payment(PaymentMethod::Cash, 400, null);
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/cashier/current');

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('session.cash_sales_in_cents', 4_000)
            ->assertJsonPath('session.expected_in_cents', 14_000);
    }

    /** @param array<string, mixed> $attributes */
    private function cashSession(string $businessDate, array $attributes = []): CashSession
    {
        return CashSession::query()->create([
            'status' => CashSessionStatus::Open,
            'open_guard' => 1,
            'business_date' => $businessDate,
            'opening_in_cents' => 0,
            'opened_at' => now(),
            'opened_by' => 1,
            'cash_sales_in_cents' => 0,
            ...$attributes,
        ]);
    }

    private function movement(
        int $sessionId,
        CashMovementKind $kind,
        int $amountInCents,
        ?string $description = null,
        ?int $staffId = null,
    ): int {
        return (int) CashMovement::query()->create([
            'cash_session_id' => $sessionId,
            'kind' => $kind,
            'amount_in_cents' => $amountInCents,
            'description' => $description,
            'staff_id' => $staffId,
            'occurred_on' => '2026-12-26',
            'created_by' => 1,
        ])->id;
    }

    private function payment(PaymentMethod $method, int $amountInCents, ?int $sessionId): void
    {
        $tab = Tab::query()->create(['client_name' => 'Ana', 'status' => TabStatus::Open, 'date' => '2026-12-26']);

        TabPayment::query()->create([
            'tab_id' => $tab->id,
            'method' => $method,
            'amount_in_cents' => $amountInCents,
            'cash_session_id' => $sessionId,
        ]);
    }
}

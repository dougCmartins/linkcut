<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Cashier\Actions\FindCashSession;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Orchestrator\Cashier\Actions\PresentCashierSession;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CashierHistoryTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
    }

    public function test_history_lists_sessions_of_the_period(): void
    {
        // Arrange — two sessions on the first day, the open one on the last, one just outside on each side
        $owner = $this->barbershop();
        $ids = app(CurrentTenant::class)->run($owner->tenant_id, function (): array {
            $this->closedSession('2026-12-19');
            $open = $this->cashSession('2026-12-26', ['opening_in_cents' => 1_000]);
            $first = $this->closedSession('2026-12-20', ['cash_sales_in_cents' => 400, 'expected_in_cents' => 1_100, 'counted_in_cents' => 1_000, 'difference_in_cents' => -100]);
            $second = $this->closedSession('2026-12-20');
            $this->closedSession('2026-12-27');
            $this->movement($open->id, CashMovementKind::Withdrawal, 300);
            $this->movement($first->id, CashMovementKind::Supply, 500);
            $this->movement($first->id, CashMovementKind::Supply, 200);
            $this->payment(2_000, $open->id);
            // Linked after the closing: the recorded values stay.
            $this->payment(9_000, $first->id);

            return ['open' => $open->id, 'second' => $second->id, 'first' => $first->id];
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/cashier/sessions?from=2026-12-20&to=2026-12-26');

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('today', '2026-12-26')
            ->assertJsonPath('next_cursor', null)
            ->assertJsonPath('items.0.status', 'open')
            ->assertJsonPath('items.0.cash_sales_in_cents', 2_000)
            ->assertJsonPath('items.0.withdrawals_in_cents', 300)
            ->assertJsonPath('items.0.expected_in_cents', 2_700)
            ->assertJsonPath('items.0.counted_in_cents', null)
            ->assertJsonPath('items.0.movements', null)
            ->assertJsonPath('items.1.supplies_in_cents', 0)
            ->assertJsonPath('items.2.status', 'closed')
            ->assertJsonPath('items.2.cash_sales_in_cents', 400)
            ->assertJsonPath('items.2.supplies_in_cents', 700)
            ->assertJsonPath('items.2.expected_in_cents', 1_100)
            ->assertJsonPath('items.2.counted_in_cents', 1_000)
            ->assertJsonPath('items.2.difference_in_cents', -100);
        $this->assertSame(array_values($ids), array_column($response->json('items'), 'id'));
    }

    public function test_history_is_sliced_by_cursor(): void
    {
        // Arrange — three sessions a day, so the slices split a day; the ids do not follow the dates
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            foreach (range(0, 50) as $index) {
                $this->closedSession(CarbonImmutable::parse('2026-12-01')->addDays($index % 17)->toDateString());
            }
        });
        $this->actingAsOwner($owner);

        // Act
        $first = $this->getJson('/api/cashier/sessions?from=2026-12-01&to=2026-12-31');
        $second = $this->getJson('/api/cashier/sessions?from=2026-12-01&to=2026-12-31&cursor='.urlencode((string) $first->json('next_cursor')));

        // Assert
        $first->assertSuccessful()->assertJsonCount(50, 'items');
        $second->assertSuccessful()->assertJsonCount(1, 'items')->assertJsonPath('next_cursor', null);
        $listed = array_column([...$first->json('items'), ...$second->json('items')], 'id');
        $expected = app(CurrentTenant::class)->run($owner->tenant_id, static fn (): array => CashSession::query()
            ->orderByDesc('business_date')->orderByDesc('id')->pluck('id')->all());
        $this->assertSame($expected, $listed);
    }

    public function test_today_is_the_day_of_the_unit_near_midnight(): void
    {
        // Arrange — 23:30 on the 26th in São Paulo is already 02:30 on the 27th in UTC
        $this->travelTo(CarbonImmutable::parse('2026-12-26 23:30:00', 'America/Sao_Paulo'));
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => $this->cashSession('2026-12-26'));
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/cashier/sessions?from=2026-12-20&to=2026-12-26');

        // Assert
        $this->assertSame('2026-12-27', now('UTC')->toDateString());
        $response->assertSuccessful()
            ->assertJsonPath('today', '2026-12-26')
            ->assertJsonPath('items.0.is_from_previous_day', false);
    }

    #[DataProvider('forgedCursors')]
    public function test_forged_cursor_is_rejected(string $cursor): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $response = $this->getJson('/api/cashier/sessions?from=2026-12-01&to=2026-12-31&cursor='.urlencode($cursor));

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(['cursor'], array_keys($response->json('errors')));
    }

    public function test_cursor_sent_as_an_array_is_rejected(): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $response = $this->getJson('/api/cashier/sessions?from=2026-12-01&to=2026-12-31&cursor[]=e30');

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(['cursor'], array_keys($response->json('errors')));
    }

    /** @return array<string, array{0: string}> */
    public static function forgedCursors(): array
    {
        $encode = static fn (mixed $parameters): string => rtrim(strtr(base64_encode((string) json_encode($parameters)), '+/', '-_'), '=');
        $valid = ['business_date' => '2026-12-20', 'id' => 1, '_pointsToNextItems' => true];

        return [
            'empty object' => ['e30'],
            'not base64 json' => ['banana'],
            'json that is not an object' => [$encode(1)],
            'column of the other list' => [$encode(['occurred_on' => '2026-12-20', 'id' => 1, '_pointsToNextItems' => true])],
            'without id' => [$encode(['business_date' => '2026-12-20', '_pointsToNextItems' => true])],
            'without direction' => [$encode(['business_date' => '2026-12-20', 'id' => 1])],
            'backwards' => [$encode([...$valid, '_pointsToNextItems' => false])],
            'invalid date' => [$encode([...$valid, 'business_date' => '2026-02-30'])],
            'date with a null byte' => [$encode([...$valid, 'business_date' => "2026-12-20\0"])],
            'date as array' => [$encode([...$valid, 'business_date' => ['2026-12-20']])],
            'id as text' => [$encode([...$valid, 'id' => '1 or 1=1'])],
            'id zero' => [$encode([...$valid, 'id' => 0])],
            'negative id' => [$encode([...$valid, 'id' => -1])],
            'huge id' => [rtrim(strtr(base64_encode('{"business_date":"2026-12-20","id":99999999999999999999,"_pointsToNextItems":true}'), '+/', '-_'), '=')],
            'date before the period' => [$encode([...$valid, 'business_date' => '2026-11-30'])],
            'date after the period' => [$encode([...$valid, 'business_date' => '2099-01-01'])],
        ];
    }

    #[DataProvider('invalidPeriods')]
    public function test_invalid_period_is_rejected(string $query, string $field): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $response = $this->getJson("/api/cashier/sessions{$query}");

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertContains($field, array_keys($response->json('errors')));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function invalidPeriods(): array
    {
        return [
            'from after to' => ['?from=2026-12-02&to=2026-12-01', 'to'],
            'invalid from' => ['?from=banana&to=2026-12-01', 'from'],
            'invalid to' => ['?from=2026-12-01&to=2026-13-40', 'to'],
            '367 days' => ['?from=2025-01-01&to=2026-01-03', 'to'],
            'no period' => ['', 'from'],
        ];
    }

    public function test_period_of_366_days_is_accepted(): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $response = $this->getJson('/api/cashier/sessions?from=2025-01-01&to=2026-01-02');

        // Assert
        $response->assertSuccessful()->assertJsonPath('items', []);
    }

    public function test_detail_of_a_closed_session_uses_the_recorded_values(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$id, $movementIds] = app(CurrentTenant::class)->run($owner->tenant_id, function (): array {
            $session = $this->cashSession('2026-12-26', ['opening_in_cents' => 1_000]);
            $this->payment(2_000, $session->id);

            return [$session->id, [
                $this->movement($session->id, CashMovementKind::Supply, 500),
                $this->movement($session->id, CashMovementKind::Withdrawal, 300),
            ]];
        });
        $this->actingAsOwner($owner);
        $this->postJson('/api/cashier/current/close', ['counted_in_cents' => 3_000, 'carry_over_in_cents' => 800])->assertSuccessful();

        // Act — a payment is linked to the session after it was closed
        $before = $this->getJson("/api/cashier/sessions/{$id}");
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => $this->payment(9_000, $id));
        $after = $this->getJson("/api/cashier/sessions/{$id}");

        // Assert
        $before->assertSuccessful()
            ->assertJsonPath('status', 'closed')
            ->assertJsonPath('cash_sales_in_cents', 2_000)
            ->assertJsonPath('supplies_in_cents', 500)
            ->assertJsonPath('withdrawals_in_cents', 300)
            ->assertJsonPath('expected_in_cents', 3_200)
            ->assertJsonPath('counted_in_cents', 3_000)
            ->assertJsonPath('difference_in_cents', -200)
            ->assertJsonPath('carry_over_in_cents', 800);
        $this->assertSame(array_reverse($movementIds), array_column($before->json('movements'), 'id'));
        // The recorded values stay; only the list of sales, read live from the tabs, sees the payment linked afterwards.
        $withoutSales = static fn (array $detail): array => array_diff_key($detail, ['cash_payments' => null]);
        $after->assertSuccessful();
        $this->assertSame($withoutSales($before->json()), $withoutSales($after->json()));
        $this->assertSame([2_000], array_column($before->json('cash_payments'), 'amount_in_cents'));
        $this->assertSame([9_000, 2_000], array_column($after->json('cash_payments'), 'amount_in_cents'));
    }

    public function test_detail_lists_the_cash_sales(): void
    {
        // Arrange — two cash sales of the session; a pix, the cash of another session and cash outside stay out
        $owner = $this->barbershop();
        [$id, $expected] = app(CurrentTenant::class)->run($owner->tenant_id, function (): array {
            $session = $this->cashSession('2026-12-26', ['opening_in_cents' => 1_000]);
            $other = $this->closedSession('2026-12-25');
            $first = $this->payment(2_000, $session->id, clientName: 'Ana');
            $second = $this->payment(500, $session->id, clientName: 'Bia');
            $this->payment(700, $session->id, method: PaymentMethod::Pix);
            $this->payment(900, $other->id);
            $this->payment(1_100, null);

            return [(int) $session->id, [
                [(int) $second->id, (int) $second->tab_id],
                [(int) $first->id, (int) $first->tab_id],
            ]];
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson("/api/cashier/sessions/{$id}");

        // Assert — newest first, with the tab, the client, the amount and the time of each sale
        $response->assertSuccessful()
            ->assertJsonPath('cash_sales_in_cents', 2_500)
            ->assertJsonCount(2, 'cash_payments')
            ->assertJsonPath('cash_payments.0.client_name', 'Bia')
            ->assertJsonPath('cash_payments.0.amount_in_cents', 500)
            ->assertJsonPath('cash_payments.1.client_name', 'Ana')
            ->assertJsonPath('cash_payments.1.amount_in_cents', 2_000)
            ->assertJsonPath('cash_payments.1.paid_at', '2026-12-26T13:00:00+00:00');
        $this->assertSame($expected, array_map(
            static fn (array $line): array => [$line['id'], $line['tab_id']],
            $response->json('cash_payments'),
        ));
    }

    public function test_unknown_session_is_not_found(): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $response = $this->getJson('/api/cashier/sessions/999');

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'CASH_SESSION_NOT_FOUND');
    }

    #[DataProvider('statuses')]
    public function test_session_read_without_its_movements_is_not_presented(bool $isOpen): void
    {
        // Arrange — FindCashSession does not read the movements
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $this->expectException(InvalidArgumentException::class);

        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($isOpen): void {
            $session = $isOpen ? $this->cashSession('2026-12-26') : $this->closedSession('2026-12-26');
            $this->movement($session->id, CashMovementKind::Supply, 500);

            // Act
            app(PresentCashierSession::class)->handle(app(FindCashSession::class)->handle($session->id));
        });
    }

    /** @return array<string, array{0: bool}> */
    public static function statuses(): array
    {
        return ['open' => [true], 'closed' => [false]];
    }

    /** @param array<string, mixed> $attributes */
    private function closedSession(string $businessDate, array $attributes = []): CashSession
    {
        return $this->cashSession($businessDate, [
            'status' => CashSessionStatus::Closed,
            'open_guard' => null,
            'closed_at' => now(),
            'closed_by' => 1,
            'expected_in_cents' => 0,
            'counted_in_cents' => 0,
            'difference_in_cents' => 0,
            'carry_over_in_cents' => 0,
            ...$attributes,
        ]);
    }

    private function movement(int $sessionId, CashMovementKind $kind, int $amountInCents): int
    {
        return (int) CashMovement::query()->create([
            'cash_session_id' => $sessionId,
            'kind' => $kind,
            'amount_in_cents' => $amountInCents,
            'occurred_on' => '2026-12-26',
            'created_by' => 1,
        ])->id;
    }

    /** One payment on a tab of its own, so each sale has a tab and a client name. */
    private function payment(
        int $amountInCents,
        ?int $sessionId,
        string $clientName = 'Ana',
        PaymentMethod $method = PaymentMethod::Cash,
    ): TabPayment {
        $tab = Tab::query()->create(['client_name' => $clientName, 'status' => TabStatus::Open, 'date' => '2026-12-26']);

        return TabPayment::query()->create([
            'tab_id' => $tab->id,
            'method' => $method,
            'amount_in_cents' => $amountInCents,
            'cash_session_id' => $sessionId,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Sales\Enums\CardBrand;
use Domain\Sales\Enums\CardKind;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cash received outside the cash register (R7): what the open session reports as `unassigned` and what
 * "Incluir no caixa" takes. Only cash, only this unit, and only tabs dated on or after the business date (exactly on
 * it when the session was reopened, R6).
 */
final class CashierUnassignedTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    private const INCLUDE_ROUTE = '/api/cashier/current/include-unassigned';

    private const LOCK_MARK = '/* for update */';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
    }

    public function test_unassigned_cash_is_reported(): void
    {
        // Arrange — the open session of today already holds one sale; five more payments wait outside
        $owner = $this->barbershop();
        $sessionId = app(CurrentTenant::class)->run($owner->tenant_id, function (): int {
            $session = $this->cashSession('2026-12-26', ['opening_in_cents' => 1_000]);
            $this->payment(2_000, '2026-12-26', sessionId: (int) $session->id);
            $this->payment(3_000, '2026-12-26');
            $this->payment(1_500, '2026-12-27');
            $this->payment(900, '2026-12-25');
            $this->payment(500, '2026-12-26', method: PaymentMethod::Pix);
            $this->payment(400, '2026-12-26', method: PaymentMethod::Card);

            return (int) $session->id;
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/cashier/current');

        // Assert — only the cash of today and of tomorrow is outside; the sale of the session stays inside
        $response->assertSuccessful()
            ->assertJsonPath('session.id', $sessionId)
            ->assertJsonPath('session.cash_sales_in_cents', 2_000)
            ->assertJsonPath('unassigned', ['total_in_cents' => 4_500, 'count' => 2]);
    }

    public function test_include_attaches_once(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $sessionId = app(CurrentTenant::class)->run($owner->tenant_id, function (): int {
            $session = $this->cashSession('2026-12-26', ['opening_in_cents' => 1_000]);
            $this->payment(2_000, '2026-12-26', sessionId: (int) $session->id);
            $this->payment(3_000, '2026-12-26');
            $this->payment(1_500, '2026-12-27');

            return (int) $session->id;
        });
        $this->actingAsOwner($owner);

        // Act
        $first = $this->postJson(self::INCLUDE_ROUTE);
        $afterFirst = $this->paymentsOf($owner);
        $this->travelTo(CarbonImmutable::parse('2026-12-26 11:00:00', 'America/Sao_Paulo'));
        $second = $this->postJson(self::INCLUDE_ROUTE);

        // Assert — every cash sale is in the session, nothing is left outside and repeating changes no row
        $first->assertSuccessful()
            ->assertJsonPath('session.id', $sessionId)
            ->assertJsonPath('session.cash_sales_in_cents', 6_500)
            ->assertJsonPath('session.expected_in_cents', 7_500)
            ->assertJsonPath('unassigned', ['total_in_cents' => 0, 'count' => 0]);
        $this->assertSame([$sessionId, $sessionId, $sessionId], array_column($afterFirst, 'cash_session_id'));
        $second->assertSuccessful()->assertExactJson($first->json());
        $this->assertSame($afterFirst, $this->paymentsOf($owner));
    }

    public function test_include_skips_other_methods_dates_and_tenants(): void
    {
        // Arrange — the other unit has its own open session and its own cash outside it
        $ownerA = $this->barbershop();
        $ownerB = $this->barbershop('bruno');
        $sessionId = app(CurrentTenant::class)->run($ownerA->tenant_id, function (): int {
            $session = $this->cashSession('2026-12-26');
            $this->payment(3_000, '2026-12-26');
            $this->payment(900, '2026-12-25');
            $this->payment(500, '2026-12-26', method: PaymentMethod::Pix);
            $this->payment(400, '2026-12-26', method: PaymentMethod::Card);

            return (int) $session->id;
        });
        app(CurrentTenant::class)->run($ownerB->tenant_id, function (): void {
            $this->cashSession('2026-12-26');
            $this->payment(7_000, '2026-12-26');
        });
        $before = $this->paymentsOf($ownerB);
        $this->actingAsOwner($ownerA);

        // Act
        $response = $this->postJson(self::INCLUDE_ROUTE);

        // Assert — only the cash of this unit dated from the business date joins the session
        $response->assertSuccessful()
            ->assertJsonPath('session.cash_sales_in_cents', 3_000)
            ->assertJsonPath('unassigned', ['total_in_cents' => 0, 'count' => 0]);
        $this->assertSame(
            [[3_000, $sessionId], [900, null], [500, null], [400, null]],
            array_map(
                static fn (array $payment): array => [$payment['amount_in_cents'], $payment['cash_session_id']],
                $this->paymentsOf($ownerA),
            ),
        );
        $this->assertSame($before, $this->paymentsOf($ownerB));
    }

    public function test_include_without_an_open_session_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $this->payment(3_000, '2026-12-26');
        });
        $before = $this->paymentsOf($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::INCLUDE_ROUTE);

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'CASH_SESSION_NOT_OPEN');
        $this->assertSame($before, $this->paymentsOf($owner));
    }

    public function test_reopened_session_reports_only_the_cash_of_its_own_date(): void
    {
        // Arrange — the session of 20/12 was reopened; cash waits on tabs before, on and after its date
        $owner = $this->barbershop();
        $this->reopenedSessionWithCashAround($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/cashier/current');

        // Assert — only the cash of 20/12 is offered
        $response->assertSuccessful()
            ->assertJsonPath('unassigned', ['total_in_cents' => 3_000, 'count' => 1]);
    }

    public function test_reopened_session_includes_only_the_cash_of_its_own_date(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $sessionId = $this->reopenedSessionWithCashAround($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::INCLUDE_ROUTE);

        // Assert — the cash of the later days stays outside the reopened session
        $response->assertSuccessful()
            ->assertJsonPath('session.cash_sales_in_cents', 3_000)
            ->assertJsonPath('unassigned', ['total_in_cents' => 0, 'count' => 0]);
        $this->assertSame(
            [[900, null], [3_000, $sessionId], [1_500, null], [2_500, null]],
            array_map(
                static fn (array $payment): array => [$payment['amount_in_cents'], $payment['cash_session_id']],
                $this->paymentsOf($owner),
            ),
        );
    }

    public function test_reopened_session_of_today_still_reports_and_takes_the_cash_of_today(): void
    {
        // Arrange — the session of today was closed and reopened
        $owner = $this->barbershop();
        $sessionId = app(CurrentTenant::class)->run($owner->tenant_id, function (): int {
            $session = $this->cashSession('2026-12-26', ['reopened_at' => now()]);
            $this->payment(3_000, '2026-12-26');

            return (int) $session->id;
        });
        $this->actingAsOwner($owner);

        // Act
        $summary = $this->getJson('/api/cashier/current');
        $included = $this->postJson(self::INCLUDE_ROUTE);

        // Assert — reopening the session of today does not shut the cash of today out
        $summary->assertSuccessful()
            ->assertJsonPath('unassigned', ['total_in_cents' => 3_000, 'count' => 1]);
        $included->assertSuccessful()
            ->assertJsonPath('session.cash_sales_in_cents', 3_000)
            ->assertJsonPath('unassigned', ['total_in_cents' => 0, 'count' => 0]);
        $this->assertSame([$sessionId], array_column($this->paymentsOf($owner), 'cash_session_id'));
    }

    public function test_reopened_session_of_today_leaves_the_cash_dated_ahead_outside(): void
    {
        // Arrange — the only cash outside is on a tab dated tomorrow
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $this->cashSession('2026-12-26', ['reopened_at' => now()]);
            $this->payment(1_500, '2026-12-27');
        });
        $this->actingAsOwner($owner);

        // Act
        $summary = $this->getJson('/api/cashier/current');
        $included = $this->postJson(self::INCLUDE_ROUTE);

        // Assert — it is neither offered nor taken (R6)
        $summary->assertSuccessful()
            ->assertJsonPath('unassigned', ['total_in_cents' => 0, 'count' => 0]);
        $included->assertSuccessful()
            ->assertJsonPath('session.cash_sales_in_cents', 0);
        $this->assertSame([null], array_column($this->paymentsOf($owner), 'cash_session_id'));
    }

    /**
     * The lock order of R11 and of the ADR 0005 (item 4): the cash register locks its own row and never a tab, so the
     * UPDATE goes by key, with no subquery on `tabs`. SQLite drops "for update", so the grammar writes it as a comment
     * here: this proves the lock is asked for inside the transaction of the flow, not that two connections wait for
     * each other (that needs MySQL). The statements are matched without quotes, which differ between grammars.
     */
    public function test_the_session_is_locked_and_no_tab_is(): void
    {
        // Arrange — one cash sale outside the open session; RefreshDatabase already holds one transaction
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $this->cashSession('2026-12-26');
            $this->payment(3_000, '2026-12-26');
        });
        $this->actingAsOwner($owner);
        $connection = DB::connection();
        $connection->setQueryGrammar(new class($connection, self::LOCK_MARK) extends SQLiteGrammar
        {
            public function __construct($connection, private readonly string $lockMark)
            {
                parent::__construct($connection);
            }

            protected function compileLock(Builder $query, $value): string
            {
                return $value === true ? $this->lockMark : '';
            }
        });
        $levelBefore = $connection->transactionLevel();
        $statements = [];
        DB::listen(static function (QueryExecuted $query) use (&$statements): void {
            if (preg_match('/\b(cash_sessions|tab_payments|tabs)\b/', $query->sql) === 1) {
                $statements[] = ['sql' => $query->sql, 'level' => $query->connection->transactionLevel()];
            }
        });

        // Act
        $response = $this->postJson(self::INCLUDE_ROUTE);

        // Assert — the session is read with the lock first, inside the transaction, and no read of tabs takes a lock
        $response->assertSuccessful();
        $this->assertMatchesRegularExpression('/^select\b.*\bcash_sessions\b/', $statements[0]['sql']);
        $this->assertStringEndsWith(self::LOCK_MARK, $statements[0]['sql']);
        $this->assertGreaterThan($levelBefore, $statements[0]['level']);
        foreach ($statements as $statement) {
            if (preg_match('/\btabs\b/', $statement['sql']) === 1) {
                $this->assertStringNotContainsString(self::LOCK_MARK, $statement['sql']);
            }
        }

        // Assert — the UPDATE matches the payments by key and by a session still null, without touching tabs
        $updates = array_values(array_filter(
            $statements,
            static fn (array $statement): bool => preg_match('/^update\b.*\btab_payments\b/', $statement['sql']) === 1,
        ));
        $this->assertCount(1, $updates);
        $this->assertDoesNotMatchRegularExpression('/\btabs\b|\bselect\b/', $updates[0]['sql']);
        $this->assertMatchesRegularExpression('/\bid\b. in \(/', $updates[0]['sql']);
        $this->assertMatchesRegularExpression('/\bcash_session_id\b.? is null/', $updates[0]['sql']);
        $this->assertGreaterThan($levelBefore, $updates[0]['level']);
    }

    /** @return int the id of the open session of 20/12, already reopened */
    private function reopenedSessionWithCashAround(User $owner): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function (): int {
            $session = $this->cashSession('2026-12-20', ['reopened_at' => now()]);
            $this->payment(900, '2026-12-19');
            $this->payment(3_000, '2026-12-20');
            $this->payment(1_500, '2026-12-21');
            $this->payment(2_500, '2026-12-26');

            return (int) $session->id;
        });
    }

    /** One payment on a tab of its own, so each one carries its own date. */
    private function payment(
        int $amountInCents,
        string $tabDate,
        ?int $sessionId = null,
        PaymentMethod $method = PaymentMethod::Cash,
    ): void {
        $tab = Tab::query()->create(['client_name' => 'Ana', 'status' => TabStatus::Open, 'date' => $tabDate]);

        TabPayment::query()->create([
            'tab_id' => $tab->id,
            'method' => $method,
            'card_brand' => $method === PaymentMethod::Card ? CardBrand::Visa : null,
            'card_kind' => $method === PaymentMethod::Card ? CardKind::Credit : null,
            'amount_in_cents' => $amountInCents,
            'cash_session_id' => $sessionId,
        ]);
    }

    /** @return list<array<string, mixed>> the payments of the unit, oldest first */
    private function paymentsOf(User $owner): array
    {
        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            static fn (): array => TabPayment::query()->orderBy('id')->get()->toArray(),
        );
    }
}

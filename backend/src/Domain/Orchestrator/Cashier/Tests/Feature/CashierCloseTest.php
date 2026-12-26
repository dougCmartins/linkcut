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
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CashierCloseTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    private const CLOSE = '/api/cashier/current/close';

    private const LOCK_MARK = '/* for update */';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('counts')]
    public function test_close_records_count_difference_and_carry_over(array $payload, int $difference, int $carryOver, ?string $note): void
    {
        // Arrange — expected: 10.000 + 2.000 - 500 - 300 - 200 = 11.000
        $owner = $this->barbershop();
        $sessionId = $this->openSession($owner, 10_000);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($sessionId): void {
            $this->movement($sessionId, CashMovementKind::Supply, 2_000);
            $this->movement($sessionId, CashMovementKind::Withdrawal, 500);
            $this->movement($sessionId, CashMovementKind::Expense, 300);
            $this->movement($sessionId, CashMovementKind::Advance, 200);
        });

        // Act
        $response = $this->postJson(self::CLOSE, $payload);

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('id', $sessionId)
            ->assertJsonPath('status', 'closed')
            ->assertJsonPath('supplies_in_cents', 2_000)
            ->assertJsonPath('expected_in_cents', 11_000)
            ->assertJsonPath('counted_in_cents', $payload['counted_in_cents'])
            ->assertJsonPath('difference_in_cents', $difference)
            ->assertJsonPath('carry_over_in_cents', $carryOver)
            ->assertJsonPath('closing_note', $note)
            ->assertJsonCount(4, 'movements');
        $session = $this->sessionOf($owner);
        $this->assertSame(CashSessionStatus::Closed, $session->status);
        $this->assertNull($session->open_guard);
        $this->assertSame(11_000, $session->expected_in_cents);
        $this->assertSame(0, $session->cash_sales_in_cents);
        $this->assertSame($payload['counted_in_cents'], $session->counted_in_cents);
        $this->assertSame($difference, $session->difference_in_cents);
        $this->assertSame($carryOver, $session->carry_over_in_cents);
        $this->assertSame($note, $session->closing_note);
        $this->assertSame($owner->id, $session->closed_by);
        $this->assertTrue(now()->equalTo($session->closed_at));
    }

    /** @return array<string, array{0: array<string, mixed>, 1: int, 2: int, 3: string|null}> */
    public static function counts(): array
    {
        return [
            'money left over' => [['counted_in_cents' => 11_500, 'carry_over_in_cents' => 11_500, 'closing_note' => 'Tip'], 500, 11_500, 'Tip'],
            'money missing' => [['counted_in_cents' => 9_000, 'carry_over_in_cents' => 4_000], -2_000, 4_000, null],
            'no carry over' => [['counted_in_cents' => 11_000], 0, 0, null],
            'empty drawer' => [['counted_in_cents' => 0, 'carry_over_in_cents' => null], -11_000, 0, null],
        ];
    }

    public function test_carry_over_above_the_count_is_rejected(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->openSession($owner, 10_000);

        // Act
        $response = $this->postJson(self::CLOSE, ['counted_in_cents' => 9_000, 'carry_over_in_cents' => 9_001]);

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(['carry_over_in_cents'], array_keys($response->json('errors')));
        $this->assertSame(CashSessionStatus::Open, $this->sessionOf($owner)->status);
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidClosings')]
    public function test_invalid_closing_is_rejected(array $payload, string $field): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->openSession($owner, 10_000);

        // Act
        $response = $this->postJson(self::CLOSE, $payload);

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame([$field], array_keys($response->json('errors')));
        $this->assertSame(CashSessionStatus::Open, $this->sessionOf($owner)->status);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidClosings(): array
    {
        return [
            'count missing' => [[], 'counted_in_cents'],
            'count null' => [['counted_in_cents' => null], 'counted_in_cents'],
            'count negative' => [['counted_in_cents' => -1], 'counted_in_cents'],
            'count above the ceiling' => [['counted_in_cents' => 100_000_001], 'counted_in_cents'],
            'carry over negative' => [['counted_in_cents' => 100, 'carry_over_in_cents' => -1], 'carry_over_in_cents'],
            'note too long' => [['counted_in_cents' => 100, 'closing_note' => str_repeat('a', 121)], 'closing_note'],
        ];
    }

    public function test_closing_twice_keeps_the_first_values(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $neverOpened = $this->postJson(self::CLOSE, ['counted_in_cents' => 100]);
        $this->openSession($owner, 10_000);
        $this->postJson(self::CLOSE, ['counted_in_cents' => 9_000, 'carry_over_in_cents' => 1_000])->assertSuccessful();
        $first = $this->sessionOf($owner)->getAttributes();
        $this->travel(5)->minutes();
        $second = $this->postJson(self::CLOSE, ['counted_in_cents' => 1]);

        // Assert
        $neverOpened->assertStatus(409)->assertJsonPath('code', 'CASH_SESSION_NOT_OPEN');
        $second->assertStatus(409)->assertJsonPath('code', 'CASH_SESSION_NOT_OPEN');
        $this->assertSame($first, $this->sessionOf($owner)->getAttributes());
    }

    public function test_close_records_the_cash_sales(): void
    {
        // Arrange — only cash linked to this session counts
        $owner = $this->barbershop();
        $sessionId = $this->openSession($owner, 10_000);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($sessionId): void {
            $this->payment(4_000, $sessionId);
            $this->payment(900, $sessionId, PaymentMethod::Pix);
            $this->payment(300, $sessionId + 1);
        });

        // Act
        $response = $this->postJson(self::CLOSE, ['counted_in_cents' => 14_000]);

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('cash_sales_in_cents', 4_000)
            ->assertJsonPath('expected_in_cents', 14_000)
            ->assertJsonPath('difference_in_cents', 0);
        $session = $this->sessionOf($owner);
        $this->assertSame(4_000, $session->cash_sales_in_cents);
        $this->assertSame(14_000, $session->expected_in_cents);
    }

    /**
     * SQLite drops "for update", so the grammar writes it as a comment here: this proves the lock is asked for inside
     * a transaction of the flow, not that two connections wait for each other (that needs MySQL).
     */
    #[DataProvider('sessionWrites')]
    public function test_close_and_reopen_lock_the_session_inside_a_transaction(bool $reopens): void
    {
        // Arrange — RefreshDatabase already holds one transaction
        $owner = $this->barbershop();
        $sessionId = $this->openSession($owner, 10_000);
        if ($reopens) {
            $this->postJson(self::CLOSE, ['counted_in_cents' => 100])->assertSuccessful();
        }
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
            $level = $query->connection->transactionLevel();
            if (preg_match('/"(cash_sessions|cash_movements|tab_payments)"/', $query->sql) === 1) {
                $statements[] = ['sql' => $query->sql, 'level' => $level];
            }
        });

        // Act
        $response = $reopens
            ? $this->postJson("/api/cashier/sessions/{$sessionId}/reopen")
            : $this->postJson(self::CLOSE, ['counted_in_cents' => 100]);

        // Assert — the lock comes before the sums and the write, all in the transaction of the flow
        $response->assertSuccessful();
        $this->assertStringContainsString('from "cash_sessions"', $statements[0]['sql']);
        $this->assertStringEndsWith(self::LOCK_MARK, $statements[0]['sql']);
        $this->assertNotEmpty(preg_grep('/^update "cash_sessions"/', array_column($statements, 'sql')));
        $this->assertGreaterThan($levelBefore, min(array_column($statements, 'level')));
    }

    /** @return array<string, array{0: bool}> */
    public static function sessionWrites(): array
    {
        return ['close' => [false], 'reopen' => [true]];
    }

    /** Signs the owner in and opens a session, written straight to the database. */
    private function openSession(User $owner, int $openingInCents): int
    {
        $this->actingAsOwner($owner);

        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn (): int => (int) $this->cashSession('2026-12-26', ['opening_in_cents' => $openingInCents])->id,
        );
    }

    private function sessionOf(User $owner): CashSession
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, static fn (): CashSession => CashSession::query()->sole());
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

    private function payment(int $amountInCents, int $sessionId, PaymentMethod $method = PaymentMethod::Cash): void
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

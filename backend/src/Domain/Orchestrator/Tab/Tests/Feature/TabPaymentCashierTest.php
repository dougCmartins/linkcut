<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Closure;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashSession;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Orchestrator\Tab\Tests\Support\TabFixtures;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabPayment;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The cash of a tab inside the cash register (ADR 0005): the payment in cash joins the open session of the unit, and
 * what a closed session already holds only changes after it is reopened.
 */
final class TabPaymentCashierTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use TabFixtures;

    private const TODAY = '2026-10-19';

    private const LOCK_MARK = '/* for update */';

    private const CLOSE_CASHIER = '/api/cashier/current/close';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_cash_payment_joins_the_open_session(): void
    {
        // Arrange: the walk-in of the owner and the tab of the barber's own appointment, register open and never reopened.
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [$barberTab] = $this->openBookingTab($owner, $staffId);
        $walkIn = $this->openWalkIn($owner);
        $sessionId = $this->openSession($owner);

        // Act
        $byOwner = $this->postJson("/api/sales/tabs/{$walkIn}/payments", ['method' => 'cash', 'amount_in_cents' => 3_500]);
        $this->actingAsOwner($barber);
        $byBarber = $this->postJson("/api/sales/tabs/{$barberTab}/payments", ['method' => 'cash', 'amount_in_cents' => 2_000]);

        // Assert
        $byOwner->assertSuccessful()->assertJsonPath('payments.0.cash_session_id', $sessionId);
        $byBarber->assertSuccessful()->assertJsonPath('payments.0.cash_session_id', $sessionId);
        $this->assertSame([$sessionId, $sessionId], $this->sessionIdsOf($owner));
        $this->actingAsOwner($owner);
        $this->getJson('/api/cashier/current')->assertOk()->assertJsonPath('session.cash_sales_in_cents', 5_500);
    }

    public function test_pix_and_card_stay_out(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openWalkIn($owner);
        $sessionId = $this->openSession($owner);
        $url = "/api/sales/tabs/{$tabId}/payments";

        // Act
        $pix = $this->postJson($url, ['method' => 'pix', 'amount_in_cents' => 1_000]);
        $card = $this->postJson($url, ['method' => 'card', 'amount_in_cents' => 1_500, 'card_kind' => 'credit', 'card_brand' => 'visa']);
        $cash = $this->postJson($url, ['method' => 'cash', 'amount_in_cents' => 2_000]);

        // Assert
        foreach ([$pix, $card] as $response) {
            $response->assertSuccessful();
        }
        $cash->assertSuccessful();
        $this->assertSame([null, null, $sessionId], $this->sessionIdsOf($owner));
        $this->getJson('/api/cashier/current')->assertOk()->assertJsonPath('session.cash_sales_in_cents', 2_000);
    }

    public function test_cash_payment_without_open_session_is_recorded_anyway(): void
    {
        // Arrange: the unit has only a closed register, so there is no open session to join (D4).
        $owner = $this->barbershop();
        $tabId = $this->openWalkIn($owner);
        $this->openSession($owner);
        $this->postJson(self::CLOSE_CASHIER, ['counted_in_cents' => 0])->assertSuccessful();
        $session = $this->sessionOf($owner)->toArray();

        // Act
        $response = $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'cash', 'amount_in_cents' => 3_500]);

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('paid_in_cents', 3_500)
            ->assertJsonPath('payments.0.cash_session_id', null);
        $this->assertSame($response->json(), $this->getJson("/api/sales/tabs/{$tabId}")->assertOk()->json());
        $this->assertSame([null], $this->sessionIdsOf($owner));
        $this->assertSame($session, $this->sessionOf($owner)->toArray());
    }

    public function test_reopened_session_of_another_day_does_not_take_new_sales(): void
    {
        // Arrange: two units, each with a reopened register; only one has the business date of the tab (R6).
        $staleOwner = $this->barbershop('rafael');
        $staleTab = $this->openWalkIn($staleOwner);
        $this->openSession($staleOwner, ['business_date' => '2026-10-18', 'reopened_at' => now(), 'reopened_by' => 1]);
        $freshOwner = $this->barbershop('navalha');
        $freshTab = $this->openWalkIn($freshOwner);
        $freshSessionId = $this->openSession($freshOwner, ['reopened_at' => now(), 'reopened_by' => 1]);

        // Act
        $this->actingAsOwner($staleOwner);
        $stale = $this->postJson("/api/sales/tabs/{$staleTab}/payments", ['method' => 'cash', 'amount_in_cents' => 3_500]);
        $this->actingAsOwner($freshOwner);
        $fresh = $this->postJson("/api/sales/tabs/{$freshTab}/payments", ['method' => 'cash', 'amount_in_cents' => 3_500]);

        // Assert
        $stale->assertSuccessful()->assertJsonPath('payments.0.cash_session_id', null);
        $fresh->assertSuccessful()->assertJsonPath('payments.0.cash_session_id', $freshSessionId);
        $this->assertSame([null], $this->sessionIdsOf($staleOwner));
        $this->assertSame([$freshSessionId], $this->sessionIdsOf($freshOwner));
    }

    public function test_cash_payment_of_a_closed_session_cannot_be_removed(): void
    {
        // Arrange: R$ 35 in cash and R$ 10 by pix on the tab, with the register closed afterwards.
        $owner = $this->barbershop();
        $tabId = $this->openWalkIn($owner);
        $sessionId = $this->openSession($owner);
        $url = "/api/sales/tabs/{$tabId}/payments";
        $cashId = (int) $this->postJson($url, ['method' => 'cash', 'amount_in_cents' => 3_500])->assertSuccessful()->json('payments.0.id');
        $pixId = (int) $this->postJson($url, ['method' => 'pix', 'amount_in_cents' => 1_000])->assertSuccessful()->json('payments.1.id');
        $this->postJson(self::CLOSE_CASHIER, ['counted_in_cents' => 3_500])->assertSuccessful();
        $session = $this->sessionOf($owner)->toArray();

        // Act: the refusal is on the payment in the closed register, not on the tab (ADR 0005, item 3).
        $refusal = $this->deleteJson("{$url}/{$cashId}");
        $removedPix = $this->deleteJson("{$url}/{$pixId}");

        // Assert
        $refusal->assertStatus(409)
            ->assertJsonPath('code', 'CASH_SESSION_CLOSED')
            ->assertJsonPath('data.cash_session_id', $sessionId)
            ->assertJsonPath('data.business_date', self::TODAY);
        $removedPix->assertOk()->assertJsonPath('payments.*.id', [$cashId]);
        $this->assertSame([$sessionId], $this->sessionIdsOf($owner));
        $this->assertSame($session, $this->sessionOf($owner)->toArray());
    }

    public function test_tab_with_cash_in_a_closed_session_cannot_be_discarded(): void
    {
        // Arrange: one tab paid in cash and one paid by pix, both open, with the register closed afterwards.
        $owner = $this->barbershop();
        $cashTab = $this->openWalkIn($owner);
        $pixTab = $this->openWalkIn($owner);
        $sessionId = $this->openSession($owner);
        $this->postJson("/api/sales/tabs/{$cashTab}/payments", ['method' => 'cash', 'amount_in_cents' => 3_500])->assertSuccessful();
        $this->postJson("/api/sales/tabs/{$pixTab}/payments", ['method' => 'pix', 'amount_in_cents' => 3_500])->assertSuccessful();
        $this->postJson(self::CLOSE_CASHIER, ['counted_in_cents' => 3_500])->assertSuccessful();
        $session = $this->sessionOf($owner)->toArray();

        // Act
        $refusal = $this->deleteJson("/api/sales/tabs/{$cashTab}");
        $discardedPix = $this->deleteJson("/api/sales/tabs/{$pixTab}");

        // Assert
        $refusal->assertStatus(409)
            ->assertJsonPath('code', 'CASH_SESSION_CLOSED')
            ->assertJsonPath('data.cash_session_id', $sessionId)
            ->assertJsonPath('data.business_date', self::TODAY);
        $discardedPix->assertNoContent();
        $this->assertSame([$cashTab], $this->inUnit($owner, fn (): array => Tab::query()->orderBy('id')->pluck('id')->all()));
        $this->assertSame([$sessionId], $this->sessionIdsOf($owner));
        $this->assertSame($session, $this->sessionOf($owner)->toArray());
    }

    public function test_after_reopening_the_session_it_can(): void
    {
        // Arrange: R$ 35 and R$ 20 in cash of a closed register that is reopened; the opening was R$ 100.
        $owner = $this->barbershop();
        $removalTab = $this->openWalkIn($owner);
        $discardTab = $this->openWalkIn($owner);
        $sessionId = $this->openSession($owner, ['opening_in_cents' => 10_000]);
        $paymentId = (int) $this->postJson("/api/sales/tabs/{$removalTab}/payments", ['method' => 'cash', 'amount_in_cents' => 3_500])
            ->assertSuccessful()->json('payments.0.id');
        $this->postJson("/api/sales/tabs/{$discardTab}/payments", ['method' => 'cash', 'amount_in_cents' => 2_000])->assertSuccessful();
        $this->postJson(self::CLOSE_CASHIER, ['counted_in_cents' => 15_500])->assertSuccessful();
        $this->postJson("/api/cashier/sessions/{$sessionId}/reopen")->assertSuccessful();
        $reopened = $this->getJson('/api/cashier/current')->assertOk();

        // Act
        $removed = $this->deleteJson("/api/sales/tabs/{$removalTab}/payments/{$paymentId}");
        $discarded = $this->deleteJson("/api/sales/tabs/{$discardTab}");

        // Assert: the expected balance falls back to the opening once the cash of both tabs is gone.
        $removed->assertOk()->assertJsonPath('paid_in_cents', 0);
        $discarded->assertNoContent();
        $reopened->assertJsonPath('session.cash_sales_in_cents', 5_500)->assertJsonPath('session.expected_in_cents', 15_500);
        $this->getJson('/api/cashier/current')->assertOk()
            ->assertJsonPath('session.cash_sales_in_cents', 0)
            ->assertJsonPath('session.expected_in_cents', 10_000);
        $this->assertSame([], $this->sessionIdsOf($owner));
    }

    public function test_tab_is_locked_before_the_cash_session(): void
    {
        // Arrange: the tab of an appointment, so the three locks of R11 are in play.
        $owner = $this->barbershop();
        [$tabId] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);
        $this->openSession($owner);
        $outerLevel = DB::transactionLevel();
        $grammar = DB::connection()->getQueryGrammar();
        $url = "/api/sales/tabs/{$tabId}/payments";

        // Act
        $record = $this->locks($this->recordStatements(fn () => $this->postJson($url, ['method' => 'cash', 'amount_in_cents' => 3_500])->assertSuccessful()));
        $paymentId = (int) $this->getJson("/api/sales/tabs/{$tabId}")->assertOk()->json('payments.0.id');
        $remove = $this->locks($this->recordStatements(fn () => $this->deleteJson("{$url}/{$paymentId}")->assertOk()));

        // Assert: appointment, then tab, then cash register, all inside the transaction of the Action.
        foreach ([$record, $remove] as $locks) {
            $this->assertSame(['booking_requests', 'tabs', 'cash_sessions'], array_column($locks, 'table'));
            $this->assertSame([$outerLevel + 1], array_values(array_unique(array_column($locks, 'level'))));
        }
        $this->assertSame($grammar, DB::connection()->getQueryGrammar(), 'The recording left its grammar on the connection.');
    }

    public function test_discarding_a_tab_locks_it_before_the_cash_session(): void
    {
        // Arrange: the tab of an appointment paid in cash, so the discard goes through the three locks of R11.
        $owner = $this->barbershop();
        [$tabId] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);
        $this->openSession($owner);
        $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'cash', 'amount_in_cents' => 3_500])->assertSuccessful();
        $outerLevel = DB::transactionLevel();
        $grammar = DB::connection()->getQueryGrammar();

        // Act
        $discard = $this->locks($this->recordStatements(fn () => $this->deleteJson("/api/sales/tabs/{$tabId}")->assertNoContent()));

        // Assert
        $this->assertSame(['booking_requests', 'tabs', 'cash_sessions'], array_column($discard, 'table'));
        $this->assertSame([$outerLevel + 1], array_values(array_unique(array_column($discard, 'level'))));
        $this->assertSame($grammar, DB::connection()->getQueryGrammar(), 'The recording left its grammar on the connection.');
    }

    public function test_session_closed_meanwhile_leaves_the_payment_out(): void
    {
        // Arrange: the register closes right after the locked read of the tab, before the payment looks for it.
        $owner = $this->barbershop();
        $tabId = $this->openWalkIn($owner);
        $this->openSession($owner);

        // Act
        $response = $this->closingTheSessionAfterTheTabIsRead(
            fn () => $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'cash', 'amount_in_cents' => 3_500]),
        );

        // Assert
        $response->assertSuccessful()->assertJsonPath('payments.0.cash_session_id', null);
        $this->assertSame([null], $this->sessionIdsOf($owner));
        $this->assertSame(CashSessionStatus::Closed, $this->sessionOf($owner)->status);
    }

    /**
     * Closes the open session of the unit as soon as the tab has been read with its lock, on the same connection: the
     * payment then finds no open register. SQLite has no row locks, so nothing waits here.
     */
    private function closingTheSessionAfterTheTabIsRead(Closure $call): mixed
    {
        $closed = false;
        DB::listen(function (QueryExecuted $query) use (&$closed): void {
            if ($closed || ! str_starts_with($query->sql, 'select * from "tabs"')) {
                return;
            }
            $closed = true;
            CashSession::query()->open()->update(['status' => CashSessionStatus::Closed, 'open_guard' => null]);
        });
        $result = $call();
        DB::getEventDispatcher()?->forget(QueryExecuted::class);

        return $result;
    }

    /**
     * The open cash session of the unit, dated today unless the attributes say otherwise.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function openSession(User $owner, array $attributes = []): int
    {
        return (int) $this->inUnit($owner, fn (): int => $this->cashSession(self::TODAY, $attributes)->id);
    }

    private function sessionOf(User $owner): CashSession
    {
        return $this->inUnit($owner, fn (): CashSession => CashSession::query()->sole());
    }

    /** @return list<int|null> the cash session of each payment of the unit, in payment order */
    private function sessionIdsOf(User $owner): array
    {
        return $this->inUnit($owner, fn (): array => TabPayment::query()->orderBy('id')->pluck('cash_session_id')->all());
    }

    /**
     * @param  list<array{sql: string, level: int}>  $statements
     * @return list<array{table: string, level: int}> the tables read with a lock, in order
     */
    private function locks(array $statements): array
    {
        $locks = [];
        foreach ($statements as ['sql' => $sql, 'level' => $level]) {
            if (str_ends_with($sql, self::LOCK_MARK) && preg_match('/ from "(\w+)"/', $sql, $match)) {
                $locks[] = ['table' => $match[1], 'level' => $level];
            }
        }

        return $locks;
    }

    /**
     * Runs the call with a grammar that writes the lock as a comment, as CloseTabConcurrencyTest does: SQLite drops
     * "for update" from the SQL, so this proves which rows are asked for in which order, not that two connections wait.
     *
     * @return list<array{sql: string, level: int}> each statement and the transaction level it ran at
     */
    private function recordStatements(Closure $call): array
    {
        $connection = DB::connection();
        $grammar = $connection->getQueryGrammar();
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
        $statements = [];
        DB::listen(function (QueryExecuted $query) use (&$statements): void {
            $statements[] = ['sql' => $query->sql, 'level' => $query->connection->transactionLevel()];
        });

        try {
            $call();
        } finally {
            // The grammar and the listener belong to the connection of the whole process: never leak them to the next test.
            $connection->setQueryGrammar($grammar);
            DB::getEventDispatcher()?->forget(QueryExecuted::class);
        }

        return $statements;
    }
}

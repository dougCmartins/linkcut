<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Closure;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Actions\AddTabItem;
use Domain\Orchestrator\Tab\Actions\ApplyTabDiscount;
use Domain\Orchestrator\Tab\Actions\ChangeTabItem;
use Domain\Orchestrator\Tab\Actions\CloseTab;
use Domain\Orchestrator\Tab\Actions\OpenTabForBooking;
use Domain\Orchestrator\Tab\Actions\RemoveTabItem;
use Domain\Orchestrator\Tab\Data\AddTabItemData;
use Domain\Orchestrator\Tab\Data\ApplyTabDiscountData;
use Domain\Orchestrator\Tab\Data\ChangeTabItemData;
use Domain\Orchestrator\Tab\Data\ClosedTabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Models\TabItem;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Closing the same tab again never duplicates the ledger, and the tab row is locked while it closes. */
final class CloseTabConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const LOCK_MARK = '/* for update */';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_ten_closings_write_one_row_each(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openTab($owner);

        // Act
        $results = [];
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $results[] = $this->close($owner, $tabId);
        }

        // Assert
        $this->assertSame([false, ...array_fill(0, 9, true)], array_map(static fn (ClosedTabData $result): bool => $result->already_closed, $results));
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($tabId): void {
            $revenue = RevenueEntry::query()->sole();
            $this->assertSame([$tabId, 5000], [$revenue->tab_id, $revenue->price_in_cents]);
            $this->assertSame($tabId, CommissionEntry::query()->sole()->tab_id);
        });
    }

    /**
     * SQLite has no row locks and drops "for update" from the SQL, so the grammar writes it as a comment here:
     * this proves CloseTab asks for the lock, not that two connections wait for each other (that needs MySQL).
     */
    public function test_close_reads_the_tab_with_a_lock(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openTab($owner);

        // Act
        $statements = array_column($this->recordStatements(fn () => $this->close($owner, $tabId)), 'sql');

        // Assert
        $onTabs = array_values(array_filter($statements, static fn (string $sql): bool => (bool) preg_match('/^(select .* from|update) "tabs"/', $sql)));
        $this->assertSame($onTabs[0], $statements[0], 'The locked read of the tab comes before everything else.');
        $this->assertStringStartsWith('select', $onTabs[0]);
        $this->assertStringEndsWith(self::LOCK_MARK, $onTabs[0]);
        $this->assertStringContainsString('"tabs"."tenant_id" = ?', $onTabs[0]);
        $this->assertCount(2, $onTabs, 'One locked read and one update.');
        $this->assertStringStartsWith('update', $onTabs[1]);
        $this->assertStringContainsString('"tabs"."tenant_id" = ?', $onTabs[1]);
    }

    /**
     * Every write locks the tab first. Only closing locks the items and payments too ("Concluir" reads them before the
     * lock, so MySQL could return the old ones); adding an item must not, or two new tabs would deadlock on the gap of
     * the index. Same limit as above: it proves which locks are asked for, not what a second connection sees.
     *
     * @param  list<string>  $lockedTables
     * @param  Closure(int, int, int): mixed  $write
     */
    #[DataProvider('tabWrites')]
    public function test_writes_lock_the_tab_first_and_only_closing_locks_the_lines(array $lockedTables, Closure $write): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openTab($owner);
        $serviceId = $this->serviceId($owner, 'Barba');
        $itemId = app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => TabItem::query()->sole()->id);
        $outerLevel = DB::transactionLevel();

        // Act
        $statements = $this->recordStatements(fn () => app(CurrentTenant::class)->run($owner->tenant_id, fn () => $write($tabId, $serviceId, $itemId)));

        // Assert
        $this->assertStringStartsWith('select * from "tabs"', $statements[0]['sql'], 'Nothing is read before the lock of the tab.');
        $locks = $this->locks($statements);
        $salesLocks = array_values(array_filter($locks, static fn (array $lock): bool => str_starts_with($lock['table'], 'tab')));
        $this->assertSame($lockedTables, array_column($salesLocks, 'table'));
        $this->assertSame([$outerLevel + 1], array_values(array_unique(array_column($salesLocks, 'level'))), 'Locked inside the transaction of the Action.');
    }

    /** @return array<string, array{0: list<string>, 1: Closure(int, int, int): mixed}> */
    public static function tabWrites(): array
    {
        return [
            'close' => [['tabs', 'tab_items', 'tab_payments'], static fn (int $tabId, int $serviceId, int $itemId) => app(CloseTab::class)->handle(new TabIdData(id: $tabId))],
            'add item' => [['tabs'], static fn (int $tabId, int $serviceId, int $itemId) => app(AddTabItem::class)->handle(
                new TabIdData(id: $tabId),
                new AddTabItemData(kind: TabItemKind::Service, ref_id: $serviceId),
            )],
            'remove item' => [['tabs'], static fn (int $tabId, int $serviceId, int $itemId) => app(RemoveTabItem::class)->handle(
                new TabIdData(id: $tabId),
                $itemId,
            )],
            'change item' => [['tabs'], static fn (int $tabId, int $serviceId, int $itemId) => app(ChangeTabItem::class)->handle(
                new TabIdData(id: $tabId),
                $itemId,
                new ChangeTabItemData(is_courtesy: true),
            )],
            'tab discount' => [['tabs'], static fn (int $tabId, int $serviceId, int $itemId) => app(ApplyTabDiscount::class)->handle(
                new TabIdData(id: $tabId),
                new ApplyTabDiscountData(percent: 10),
            )],
        ];
    }

    /** "Concluir" and "Reabrir" lock the appointment and then the tab: the routes must follow or they could deadlock. */
    public function test_close_and_reopen_routes_lock_the_appointment_before_the_tab(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openTab($owner);
        $outerLevel = DB::transactionLevel();

        // Act
        $close = $this->locks($this->recordStatements(fn () => $this->postJson("/api/sales/tabs/{$tabId}/close")->assertOk()));
        $reopen = $this->locks($this->recordStatements(fn () => $this->postJson("/api/sales/tabs/{$tabId}/reopen")->assertOk()));

        // Assert
        foreach ([$close, $reopen] as $locks) {
            $this->assertSame(['booking_requests', 'tabs'], array_column(array_slice($locks, 0, 2), 'table'));
            $this->assertSame([$outerLevel + 1, $outerLevel + 1], array_column(array_slice($locks, 0, 2), 'level'));
        }
    }

    public function test_payment_and_discard_routes_lock_the_appointment_before_the_tab(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openTab($owner);
        $outerLevel = DB::transactionLevel();
        $url = "/api/sales/tabs/{$tabId}";

        // Act
        $add = $this->locks($this->recordStatements(fn () => $this->postJson("{$url}/payments", ['method' => 'pix', 'amount_in_cents' => 1000])->assertSuccessful()));
        $paymentId = $this->getJson($url)->json('payments.0.id');
        $remove = $this->locks($this->recordStatements(fn () => $this->deleteJson("{$url}/payments/{$paymentId}")->assertOk()));
        $discard = $this->locks($this->recordStatements(fn () => $this->deleteJson($url)->assertNoContent()));

        // Assert: the lines are not locked, or two new tabs could deadlock on the gap of the index.
        foreach ([$add, $remove, $discard] as $locks) {
            $this->assertSame([
                ['table' => 'booking_requests', 'level' => $outerLevel + 1],
                ['table' => 'tabs', 'level' => $outerLevel + 1],
            ], $locks);
        }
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
     * Runs the call with a grammar that writes the lock as a comment.
     *
     * @return list<array{sql: string, level: int}> each statement and the transaction level it ran at
     */
    private function recordStatements(Closure $call): array
    {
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
        $statements = [];
        DB::listen(function (QueryExecuted $query) use (&$statements): void {
            $statements[] = ['sql' => $query->sql, 'level' => $query->connection->transactionLevel()];
        });
        $call();

        return $statements;
    }

    private function openTab(User $owner): int
    {
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn (): int => app(OpenTabForBooking::class)->handle(new BookingRequestIdData(id: $booking->id))->id,
        );
    }

    private function close(User $owner, int $tabId): ClosedTabData
    {
        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn (): ClosedTabData => app(CloseTab::class)->handle(new TabIdData(id: $tabId)),
        );
    }
}

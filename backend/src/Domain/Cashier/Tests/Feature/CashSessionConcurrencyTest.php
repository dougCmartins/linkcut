<?php

declare(strict_types=1);

namespace Domain\Cashier\Tests\Feature;

use Closure;
use Domain\Cashier\Actions\CloseCashSession;
use Domain\Cashier\Actions\DeleteCashMovement;
use Domain\Cashier\Actions\FindCashSession;
use Domain\Cashier\Actions\FindOpenCashSession;
use Domain\Cashier\Actions\OpenCashSession;
use Domain\Cashier\Actions\ReopenCashSession;
use Domain\Cashier\Actions\StoreCashMovement;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Data\CloseCashSessionData;
use Domain\Cashier\Data\OpenCashSessionData;
use Domain\Cashier\Data\StoreCashMovementData;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Exceptions\CashSessionAlreadyOpenException;
use Domain\Cashier\Models\CashSession;
use Domain\Identity\Models\User;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Repeated openings leave one open session, and every write reads the session with a lock first. */
final class CashSessionConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private const LOCK_MARK = '/* for update */';

    public function test_ten_openings_leave_one_open_session(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;

        app(CurrentTenant::class)->run($tenantId, function (): void {
            $opened = [];
            $refused = 0;

            // Act
            for ($attempt = 0; $attempt < 10; $attempt++) {
                try {
                    $opened[] = $this->open()->id;
                } catch (CashSessionAlreadyOpenException) {
                    $refused++;
                }
            }

            // Assert
            $this->assertCount(1, $opened);
            $this->assertSame(9, $refused);
            $this->assertSame($opened, CashSession::query()->pluck('id')->all());
            $this->assertSame(1, CashSession::query()->open()->count());
        });
    }

    /**
     * SQLite has no row locks and drops "for update" from the SQL, so the grammar writes it as a comment here:
     * this proves each Action asks for the lock, not that two connections wait for each other (that needs MySQL).
     *
     * @param  Closure(self): Closure  $arrange  prepares the data and returns the write under test
     */
    #[DataProvider('writes')]
    public function test_writes_read_the_session_with_a_lock(Closure $arrange): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;

        app(CurrentTenant::class)->run($tenantId, function () use ($arrange): void {
            $write = $arrange($this);
            $connection = DB::connection();
            $connection->setQueryGrammar($this->grammarThatShowsTheLock());
            $connection->flushQueryLog();
            $connection->enableQueryLog();

            // Act
            DB::transaction($write);

            // Assert
            $statements = array_column($connection->getQueryLog(), 'query');
            $onSessions = array_values(array_filter($statements, static fn (string $sql): bool => (bool) preg_match('/(from|into|update) "cash_sessions"/', $sql)));
            $writes = array_values(array_filter($statements, static fn (string $sql): bool => (bool) preg_match('/^(insert|update|delete)/', $sql)));
            $this->assertNotEmpty($onSessions);
            $this->assertNotEmpty($writes);
            $this->assertStringStartsWith('select', $onSessions[0]);
            $this->assertStringEndsWith(self::LOCK_MARK, $onSessions[0]);
            $this->assertStringContainsString('"cash_sessions"."tenant_id" = ?', $onSessions[0]);
            $this->assertLessThan(
                array_search($writes[0], $statements, true),
                array_search($onSessions[0], $statements, true),
                'The locked read of the session comes before any write.',
            );
        });
    }

    /** @return array<string, array{0: Closure(self): Closure}> */
    public static function writes(): array
    {
        return [
            'store movement' => [static function (self $test): Closure {
                $test->open();

                return static fn () => $test->withdraw();
            }],
            'delete movement' => [static function (self $test): Closure {
                $test->open();
                $id = $test->withdraw();

                return static fn () => app(DeleteCashMovement::class)->handle($id, 7);
            }],
            'close' => [static function (self $test): Closure {
                $test->open();

                return static fn () => $test->close();
            }],
            'reopen' => [static function (self $test): Closure {
                $test->open();
                $id = $test->close()->id;

                return static fn () => app(ReopenCashSession::class)->handle($id, 7);
            }],
        ];
    }

    public function test_finders_lock_the_session_only_when_asked(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;

        app(CurrentTenant::class)->run($tenantId, function (): void {
            $id = $this->open()->id;
            $connection = DB::connection();
            $connection->setQueryGrammar($this->grammarThatShowsTheLock());
            $connection->flushQueryLog();
            $connection->enableQueryLog();

            // Act
            $found = [
                app(FindOpenCashSession::class)->handle(lock: true)?->id,
                app(FindCashSession::class)->handle($id, lock: true)->id,
                app(FindOpenCashSession::class)->handle()?->id,
                app(FindCashSession::class)->handle($id)->id,
            ];

            // Assert
            $locked = array_map(
                static fn (string $sql): bool => str_ends_with($sql, self::LOCK_MARK),
                array_column($connection->getQueryLog(), 'query'),
            );
            $this->assertSame([$id, $id, $id, $id], $found);
            $this->assertSame([true, true, false, false], $locked);
        });
    }

    private function grammarThatShowsTheLock(): SQLiteGrammar
    {
        return new class(DB::connection(), self::LOCK_MARK) extends SQLiteGrammar
        {
            public function __construct($connection, private readonly string $lockMark)
            {
                parent::__construct($connection);
            }

            protected function compileLock(Builder $query, $value): string
            {
                return $value === true ? $this->lockMark : '';
            }
        };
    }

    private function open(): CashSessionData
    {
        return app(OpenCashSession::class)->handle(new OpenCashSessionData(opening_in_cents: 10_000), '2026-12-26', 7);
    }

    private function close(): CashSessionData
    {
        return app(CloseCashSession::class)->handle(new CloseCashSessionData(counted_in_cents: 10_000), 0, 7);
    }

    private function withdraw(): int
    {
        return app(StoreCashMovement::class)->handle(new StoreCashMovementData(
            kind: CashMovementKind::Withdrawal,
            amount_in_cents: 100,
            description: null,
            staff_id: null,
            one_off_expense_id: null,
            occurred_on: '2026-12-26',
            created_by: 7,
        ))->id;
    }
}

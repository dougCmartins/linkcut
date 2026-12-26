<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\OneOffExpense;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** Money put in or taken out of the open session. It is 22:30 of the 25th in the unit, already the 26th on the server (UTC). */
final class CashMovementTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

    private const MOVEMENTS = '/api/cashier/current/movements';

    private const TODAY = '2026-12-25';

    private const LOCK_MARK = '/* for update */';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-26 01:30:00', 'UTC'));
    }

    public function test_supply_and_withdrawal_are_recorded(): void
    {
        // Arrange — the session was opened the day before: the movement takes the date of today
        $owner = $this->shopWithOpenSession(5_000, '2026-12-24');

        // Act
        $supply = $this->postJson(self::MOVEMENTS, ['kind' => 'supply', 'amount_in_cents' => 10_000_000, 'description' => 'Change']);
        $withdrawal = $this->postJson(self::MOVEMENTS, ['kind' => 'withdrawal', 'amount_in_cents' => 1]);

        // Assert
        $supply->assertSuccessful()
            ->assertJsonPath('today', self::TODAY)
            ->assertJsonPath('session.supplies_in_cents', 10_000_000)
            ->assertJsonPath('session.expected_in_cents', 10_005_000);
        $withdrawal->assertSuccessful()
            ->assertJsonPath('session.withdrawals_in_cents', 1)
            ->assertJsonPath('session.expected_in_cents', 10_004_999)
            ->assertJsonCount(2, 'session.movements');
        $recorded = array_map(static fn (CashMovement $movement): array => [
            $movement->kind,
            $movement->amount_in_cents,
            $movement->description,
            $movement->occurred_on->toDateString(),
            $movement->created_by,
            $movement->one_off_expense_id,
        ], $this->movementsOf($owner));
        $this->assertSame([
            [CashMovementKind::Supply, 10_000_000, 'Change', self::TODAY, (int) $owner->id, null],
            [CashMovementKind::Withdrawal, 1, null, self::TODAY, (int) $owner->id, null],
        ], $recorded);
        $this->assertSame([], $this->expensesOf($owner));
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('validMovements')]
    public function test_movement_needs_an_open_session(array $payload): void
    {
        // Arrange
        $owner = $this->shop();

        // Act
        $response = $this->postJson(self::MOVEMENTS, $payload);

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'CASH_SESSION_NOT_OPEN');
        $this->assertNothingRecorded($owner);
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function validMovements(): array
    {
        return [
            'supply' => [['kind' => 'supply', 'amount_in_cents' => 500]],
            'withdrawal' => [['kind' => 'withdrawal', 'amount_in_cents' => 500]],
            'expense' => [['kind' => 'expense', 'amount_in_cents' => 500, 'description' => 'Coffee']],
        ];
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidMovements')]
    public function test_invalid_amount_is_rejected(array $payload, string $field): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession();

        // Act
        $response = $this->postJson(self::MOVEMENTS, $payload);

        // Assert
        $this->assertRejected($response, $field);
        $this->assertNothingRecorded($owner);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidMovements(): array
    {
        return [
            'zero' => [['kind' => 'supply', 'amount_in_cents' => 0], 'amount_in_cents'],
            'above the limit' => [['kind' => 'withdrawal', 'amount_in_cents' => 10_000_001], 'amount_in_cents'],
            'unknown kind' => [['kind' => 'sale', 'amount_in_cents' => 500], 'kind'],
            'description too long' => [['kind' => 'supply', 'amount_in_cents' => 500, 'description' => str_repeat('a', 41)], 'description'],
            'barber in a supply' => [['kind' => 'supply', 'amount_in_cents' => 500, 'staff_id' => 1], 'staff_id'],
            'barber in a withdrawal' => [['kind' => 'withdrawal', 'amount_in_cents' => 500, 'staff_id' => 1], 'staff_id'],
            'barber in an expense' => [['kind' => 'expense', 'amount_in_cents' => 500, 'description' => 'Coffee', 'staff_id' => 1], 'staff_id'],
            'advance without barber' => [['kind' => 'advance', 'amount_in_cents' => 500], 'staff_id'],
        ];
    }

    public function test_withdrawal_above_the_balance_is_accepted(): void
    {
        // Arrange
        $this->shopWithOpenSession(1_000);

        // Act
        $response = $this->postJson(self::MOVEMENTS, ['kind' => 'withdrawal', 'amount_in_cents' => 1_500]);

        // Assert
        $response->assertSuccessful()->assertJsonPath('session.expected_in_cents', -500);
    }

    #[DataProvider('staffWhoCannotTakeAnAdvance')]
    public function test_advance_needs_an_active_staff_of_this_unit(string $case): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession();
        $staffId = match ($case) {
            'unknown' => 999_999,
            'another tenant' => $this->barberStaff($this->barbershop('bruno'))[1],
            'removed' => $this->staffWith($owner, ['removed_at' => now()]),
            'deactivated' => $this->staffWith($owner, ['active' => false]),
            'lent to another unit' => $this->lend($owner)['origin_staff_id'],
        };

        // Act
        $response = $this->postJson(self::MOVEMENTS, ['kind' => 'advance', 'amount_in_cents' => 500, 'staff_id' => $staffId]);

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertNothingRecorded($owner);
    }

    /** @return array<string, array{0: string}> */
    public static function staffWhoCannotTakeAnAdvance(): array
    {
        return [
            'unknown' => ['unknown'],
            'another tenant' => ['another tenant'],
            'removed' => ['removed'],
            'deactivated' => ['deactivated'],
            'lent to another unit' => ['lent to another unit'],
        ];
    }

    public function test_advance_to_a_borrowed_barber_is_accepted(): void
    {
        // Arrange
        $owner = $this->shop();
        ['branch_id' => $branchId, 'branch_staff_id' => $staffId] = $this->lend($owner);
        app(CurrentTenant::class)->run($branchId, fn () => $this->cashSession(self::TODAY));

        // Act
        $response = $this->postJson(
            self::MOVEMENTS,
            ['kind' => 'advance', 'amount_in_cents' => 500, 'staff_id' => $staffId],
            ['X-Unit' => (string) $branchId],
        );

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('session.advances_in_cents', 500)
            ->assertJsonPath('session.movements.0.staff_id', $staffId)
            ->assertJsonPath('session.movements.0.staff_name', 'João Barbeiro');
    }

    public function test_advance_writes_no_expense_and_no_commission(): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession(1_000);
        [, $staffId] = $this->barberStaff($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, static fn () => CommissionEntry::query()->create([
            'staff_id' => $staffId,
            'date' => self::TODAY,
            'base_in_cents' => 5_000,
            'percent' => 40,
            'adjustments_json' => [],
            'amount_in_cents' => 2_000,
        ]));
        $commissions = fn (): array => DB::table('commission_entries')->get()->map(static fn (object $row): array => (array) $row)->all();
        $before = $commissions();

        // Act
        $response = $this->postJson(self::MOVEMENTS, ['kind' => 'advance', 'amount_in_cents' => 300, 'staff_id' => $staffId]);

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('session.advances_in_cents', 300)
            ->assertJsonPath('session.expected_in_cents', 700);
        $this->assertSame($staffId, $this->movementsOf($owner)[0]->staff_id);
        $this->assertSame([], $this->expensesOf($owner));
        $this->assertCount(1, $before);
        $this->assertSame($before, $commissions());
    }

    public function test_expense_creates_one_expense_counted_once(): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession(5_000);
        $description = str_repeat('c', 40);
        $before = $this->monthExpenses();

        // Act
        $response = $this->postJson(self::MOVEMENTS, ['kind' => 'expense', 'amount_in_cents' => 1_200, 'description' => $description]);

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('session.expenses_in_cents', 1_200)
            ->assertJsonPath('session.expected_in_cents', 3_800);
        $expenses = $this->expensesOf($owner);
        $this->assertCount(1, $expenses);
        $this->assertSame([$description, 1_200, self::TODAY], [$expenses[0]->description, $expenses[0]->amount_in_cents, $expenses[0]->date]);
        $this->assertSame([(int) $expenses[0]->id], array_column($this->movementsOf($owner), 'one_off_expense_id'));
        $this->assertSame($before + 1_200, $this->monthExpenses());
    }

    /** @param array<string, mixed> $description */
    #[DataProvider('invalidExpenseDescriptions')]
    public function test_expense_without_description_is_rejected(array $description): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession();

        // Act
        $response = $this->postJson(self::MOVEMENTS, ['kind' => 'expense', 'amount_in_cents' => 500, ...$description]);

        // Assert
        $this->assertRejected($response, 'description');
        $this->assertNothingRecorded($owner);
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function invalidExpenseDescriptions(): array
    {
        return [
            'missing' => [[]],
            'blank' => [['description' => '   ']],
            'too long' => [['description' => str_repeat('a', 41)]],
        ];
    }

    public function test_failed_movement_leaves_no_expense(): void
    {
        // Arrange — the movement fails after the expense was written
        $owner = $this->shopWithOpenSession();
        $expensesWhenItFailed = null;
        CashMovement::creating(static function () use (&$expensesWhenItFailed): void {
            $expensesWhenItFailed = OneOffExpense::query()->count();

            throw new RuntimeException('Forced failure.');
        });

        // Act
        $response = $this->postJson(self::MOVEMENTS, ['kind' => 'expense', 'amount_in_cents' => 500, 'description' => 'Coffee']);

        // Assert
        $response->assertStatus(500);
        $this->assertSame(1, $expensesWhenItFailed);
        $this->assertNothingRecorded($owner);
    }

    public function test_removing_a_movement_restores_the_balance(): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession(5_000);
        $keptId = $this->add(['kind' => 'supply', 'amount_in_cents' => 1_000]);
        $removedId = $this->add(['kind' => 'withdrawal', 'amount_in_cents' => 2_000]);

        // Act
        $response = $this->deleteJson(self::MOVEMENTS."/{$removedId}");

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('session.withdrawals_in_cents', 0)
            ->assertJsonPath('session.expected_in_cents', 6_000)
            ->assertJsonCount(1, 'session.movements')
            ->assertJsonPath('session.movements.0.id', $keptId);
        $this->assertSame([$keptId], array_column($this->movementsOf($owner), 'id'));
    }

    #[DataProvider('expenseAlreadyRemoved')]
    public function test_removing_an_expense_movement_removes_the_expense(bool $alreadyRemoved): void
    {
        // Arrange — another expense of the month stays
        $owner = $this->shopWithOpenSession(5_000);
        $this->postJson('/api/finance/one-off-expenses', ['description' => 'Towels', 'amount_in_cents' => 900, 'date' => self::TODAY])->assertSuccessful();
        $before = $this->monthExpenses();
        $movementId = $this->add(['kind' => 'expense', 'amount_in_cents' => 1_200, 'description' => 'Coffee']);
        if ($alreadyRemoved) {
            $expenseId = $this->movementsOf($owner)[0]->one_off_expense_id;
            $this->deleteJson("/api/finance/one-off-expenses/{$expenseId}")->assertSuccessful();
        }

        // Act
        $response = $this->deleteJson(self::MOVEMENTS."/{$movementId}");

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('session.expenses_in_cents', 0)
            ->assertJsonPath('session.expected_in_cents', 5_000)
            ->assertJsonPath('session.movements', []);
        $this->assertSame([], $this->movementsOf($owner));
        $this->assertSame(['Towels'], array_column($this->expensesOf($owner), 'description'));
        $this->assertSame($before, $this->monthExpenses());
    }

    /** @return array<string, array{0: bool}> */
    public static function expenseAlreadyRemoved(): array
    {
        return ['expense still there' => [false], 'expense already removed in the expenses screen' => [true]];
    }

    public function test_closed_session_refuses_changes(): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession(5_000, '2026-12-24');
        $movementId = $this->add(['kind' => 'expense', 'amount_in_cents' => 1_200, 'description' => 'Coffee']);
        $sessionId = app(CurrentTenant::class)->run($owner->tenant_id, static function (): int {
            $session = CashSession::query()->sole();
            $session->update(['status' => CashSessionStatus::Closed, 'open_guard' => null]);

            return (int) $session->id;
        });

        // Act
        $removal = $this->deleteJson(self::MOVEMENTS."/{$movementId}");
        $addition = $this->postJson(self::MOVEMENTS, ['kind' => 'supply', 'amount_in_cents' => 500]);

        // Assert
        $removal->assertStatus(409)
            ->assertJsonPath('code', 'CASH_SESSION_CLOSED')
            ->assertJsonPath('data.cash_session_id', $sessionId)
            ->assertJsonPath('data.business_date', '2026-12-24');
        $addition->assertStatus(409)->assertJsonPath('code', 'CASH_SESSION_NOT_OPEN');
        $this->assertSame([$movementId], array_column($this->movementsOf($owner), 'id'));
        $this->assertCount(1, $this->expensesOf($owner));
    }

    public function test_movement_of_an_older_closed_session_is_refused_while_another_is_open(): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession(5_000, '2026-12-24');
        $oldMovementId = $this->add(['kind' => 'supply', 'amount_in_cents' => 1_200]);
        $oldSessionId = app(CurrentTenant::class)->run($owner->tenant_id, function (): int {
            $old = CashSession::query()->sole();
            $old->update(['status' => CashSessionStatus::Closed, 'open_guard' => null]);
            $this->cashSession(self::TODAY);

            return (int) $old->id;
        });

        // Act
        $response = $this->deleteJson(self::MOVEMENTS."/{$oldMovementId}");

        // Assert
        $response->assertStatus(409)
            ->assertJsonPath('code', 'CASH_SESSION_CLOSED')
            ->assertJsonPath('data.cash_session_id', $oldSessionId)
            ->assertJsonPath('data.business_date', '2026-12-24');
        $this->assertSame([$oldMovementId], array_column($this->movementsOf($owner), 'id'));
    }

    public function test_unknown_movement_is_not_found(): void
    {
        // Arrange
        $owner = $this->shopWithOpenSession();
        $movementId = $this->add(['kind' => 'supply', 'amount_in_cents' => 500]);

        // Act
        $response = $this->deleteJson(self::MOVEMENTS.'/'.($movementId + 1));

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'CASH_MOVEMENT_NOT_FOUND');
        $this->assertSame([$movementId], array_column($this->movementsOf($owner), 'id'));
    }

    /**
     * SQLite drops "for update", so the grammar writes it as a comment here: this proves the lock is asked for inside
     * a transaction of the flow, not that two connections wait for each other (that needs MySQL).
     */
    #[DataProvider('movementWrites')]
    public function test_movement_writes_lock_the_session_inside_a_transaction(bool $removes): void
    {
        // Arrange — RefreshDatabase already holds one transaction
        $this->shopWithOpenSession();
        $payload = ['kind' => 'expense', 'amount_in_cents' => 500, 'description' => 'Coffee'];
        $movementId = $removes ? $this->add($payload) : null;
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
            if (preg_match('/"(cash_sessions|one_off_expenses)"/', $query->sql) === 1) {
                $statements[] = ['sql' => $query->sql, 'level' => $query->connection->transactionLevel()];
            }
        });

        // Act
        $response = $removes ? $this->deleteJson(self::MOVEMENTS."/{$movementId}") : $this->postJson(self::MOVEMENTS, $payload);

        // Assert — the lock comes before the expense is touched, and the answer is read after the commit
        $response->assertSuccessful();
        $this->assertStringContainsString('from "cash_sessions"', $statements[0]['sql']);
        $this->assertStringEndsWith(self::LOCK_MARK, $statements[0]['sql']);
        $this->assertGreaterThan($levelBefore, $statements[0]['level']);
        $this->assertSame($levelBefore, $statements[array_key_last($statements)]['level']);
    }

    /** @return array<string, array{0: bool}> */
    public static function movementWrites(): array
    {
        return ['add' => [false], 'remove' => [true]];
    }

    /** The owner, signed in, of a unit in São Paulo without a cash session. */
    private function shop(): User
    {
        $owner = $this->barbershop();
        Tenant::query()->whereKey($owner->tenant_id)->update(['timezone' => 'America/Sao_Paulo']);
        $this->actingAsOwner($owner);

        return $owner;
    }

    private function shopWithOpenSession(int $openingInCents = 0, string $businessDate = self::TODAY): User
    {
        $owner = $this->shop();
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => $this->cashSession($businessDate, ['opening_in_cents' => $openingInCents]));

        return $owner;
    }

    /**
     * Records a movement through the API and returns its id.
     *
     * @param  array<string, mixed>  $payload
     */
    private function add(array $payload): int
    {
        return (int) $this->postJson(self::MOVEMENTS, $payload)->assertSuccessful()->json('session.movements.0.id');
    }

    /** @param array<string, mixed> $attributes */
    private function staffWith(User $owner, array $attributes): int
    {
        [, $staffId] = $this->barberStaff($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, static fn () => Staff::query()->whereKey($staffId)->update($attributes));

        return $staffId;
    }

    /**
     * Lends a barber of the main unit to a new branch, through the real flow.
     *
     * @return array{branch_id: int, origin_staff_id: int, branch_staff_id: int}
     */
    private function lend(User $owner): array
    {
        Notification::fake();
        $branchId = $this->branchOf($owner);
        [$barber, $staff] = $this->teamBarber($owner);
        $this->move($staff->id, $branchId, ['kind' => 'loan', 'ends_on' => '2026-12-31'])->assertCreated();

        return [
            'branch_id' => $branchId,
            'origin_staff_id' => (int) $staff->id,
            'branch_staff_id' => (int) app(CurrentTenant::class)->run($branchId, static fn () => Staff::query()->where('user_id', $barber->id)->sole()->id),
        ];
    }

    private function monthExpenses(): int
    {
        return (int) $this->getJson('/api/finance/month-to-date')->assertSuccessful()->json('expenses.total_in_cents');
    }

    /** @return list<CashMovement> */
    private function movementsOf(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, static fn (): array => CashMovement::query()->orderBy('id')->get()->all());
    }

    /** @return list<OneOffExpense> */
    private function expensesOf(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, static fn (): array => OneOffExpense::query()->orderBy('id')->get()->all());
    }

    private function assertNothingRecorded(User $owner): void
    {
        $this->assertSame([], $this->movementsOf($owner));
        $this->assertSame([], $this->expensesOf($owner));
    }

    private function assertRejected(TestResponse $response, string $field): void
    {
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame([$field], array_keys($response->json('errors')));
    }
}

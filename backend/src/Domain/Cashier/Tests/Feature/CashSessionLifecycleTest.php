<?php

declare(strict_types=1);

namespace Domain\Cashier\Tests\Feature;

use Closure;
use Domain\Cashier\Actions\CloseCashSession;
use Domain\Cashier\Actions\DeleteCashMovement;
use Domain\Cashier\Actions\OpenCashSession;
use Domain\Cashier\Actions\ReopenCashSession;
use Domain\Cashier\Actions\ShowCashSession;
use Domain\Cashier\Actions\ShowLastCarryOver;
use Domain\Cashier\Actions\StoreCashMovement;
use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Data\CloseCashSessionData;
use Domain\Cashier\Data\OpenCashSessionData;
use Domain\Cashier\Data\StoreCashMovementData;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Exceptions\CashSessionAlreadyOpenException;
use Domain\Cashier\Exceptions\CashSessionClosedException;
use Domain\Cashier\Exceptions\CashSessionNotOpenException;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Identity\Models\User;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Tests\TestCase;
use Throwable;

/** Opening, moving, closing and reopening a cash session (rules R3 to R5 of the cashier). */
final class CashSessionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-26 18:00:00');
    }

    public function test_opening_and_movement_record_every_field(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $opening = new OpenCashSessionData(opening_in_cents: 10_000, note: 'Coins in the drawer');
            $input = new StoreCashMovementData(
                kind: CashMovementKind::Advance,
                amount_in_cents: 300,
                description: 'Lunch',
                staff_id: 41,
                one_off_expense_id: 52,
                occurred_on: '2026-12-27',
                created_by: 6,
            );

            // Act
            $session = app(OpenCashSession::class)->handle($opening, '2026-12-26', 7);
            $movement = app(StoreCashMovement::class)->handle($input);

            // Assert
            $expectedSession = [
                'status' => 'open',
                'open_guard' => 1,
                'business_date' => '2026-12-26',
                'opening_in_cents' => 10_000,
                'note' => 'Coins in the drawer',
                'opened_at' => '2026-12-26 18:00:00',
                'opened_by' => 7,
            ];
            $expectedMovement = [
                'cash_session_id' => $session->id,
                'kind' => 'advance',
                'amount_in_cents' => 300,
                'description' => 'Lunch',
                'staff_id' => 41,
                'one_off_expense_id' => 52,
                'occurred_on' => '2026-12-27',
                'created_by' => 6,
            ];
            $movementRow = (array) CashMovement::query()->toBase()->sole();
            $this->assertSame($expectedSession, array_intersect_key($this->row($session->id), $expectedSession));
            $this->assertSame($expectedMovement, array_intersect_key($movementRow, $expectedMovement));
            $this->assertSame($expectedMovement, array_intersect_key($movement->toArray(), $expectedMovement));
            $this->assertSame(
                ['2026-12-26', 'Coins in the drawer', now()->toIso8601String(), 7],
                [$session->business_date, $session->note, $session->opened_at, $session->opened_by],
            );
        });
    }

    public function test_close_records_expected_difference_and_carry_over(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $opened = $this->open(10_000);
            $this->move(CashMovementKind::Supply, 3_000);
            $this->move(CashMovementKind::Withdrawal, 500);
            $this->move(CashMovementKind::Withdrawal, 200);
            $this->move(CashMovementKind::Expense, 50);
            $this->move(CashMovementKind::Advance, 4);

            // Act
            $closed = app(CloseCashSession::class)->handle(new CloseCashSessionData(32_000, 1_500, 'Till note'), 20_000, 8);
            $recorded = $this->row($opened->id);
            $this->catching(CashSessionNotOpenException::class, fn () => $this->close(1, 0));

            // Assert
            $expected = [
                'status' => 'closed',
                'open_guard' => null,
                'closed_at' => '2026-12-26 18:00:00',
                'closed_by' => 8,
                'cash_sales_in_cents' => 20_000,
                'expected_in_cents' => 32_246,
                'counted_in_cents' => 32_000,
                'difference_in_cents' => -246,
                'carry_over_in_cents' => 1_500,
                'closing_note' => 'Till note',
            ];
            $this->assertSame($expected, array_intersect_key($recorded, $expected));
            $this->assertSame([CashSessionStatus::Closed, 32_246, -246], [$closed->status, $closed->expected_in_cents, $closed->difference_in_cents]);
            $this->assertSame($recorded, $this->row($opened->id));
        });
    }

    public function test_carry_over_above_the_count_is_refused(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $session = $this->open();

            // Act
            $this->catching(InvalidArgumentException::class, fn () => $this->close(1_000, 1_001));

            // Assert
            $this->assertSame(['open', 1], [$this->row($session->id)['status'], $this->row($session->id)['open_guard']]);
        });
    }

    public function test_closed_session_refuses_movement_and_removal(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $this->open();
            $movement = $this->move(CashMovementKind::Withdrawal, 300);
            $session = $this->close();

            // Act
            $this->catching(CashSessionNotOpenException::class, fn () => $this->move(CashMovementKind::Supply, 100));
            $refusal = $this->catching(CashSessionClosedException::class, fn () => app(DeleteCashMovement::class)->handle($movement->id, 9));

            // Assert
            $this->assertSame(['cash_session_id' => $session->id, 'business_date' => '2026-12-26'], $refusal->getErrorData());
            $this->assertSame([$movement->id], CashMovement::query()->pluck('id')->all());
        });
    }

    public function test_reopen_clears_the_closing_and_is_refused_with_another_open(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $first = $this->open();
            app(CloseCashSession::class)->handle(new CloseCashSessionData(9_000, 500, 'Till note'), 700, 8);
            $second = $this->open();
            $before = [$this->row($first->id), $this->row($second->id)];

            // Act
            $this->catching(CashSessionAlreadyOpenException::class, fn () => app(ReopenCashSession::class)->handle($first->id, 9));
            $this->catching(CashSessionAlreadyOpenException::class, fn () => app(ReopenCashSession::class)->handle($second->id, 9));
            $afterRefusals = [$this->row($first->id), $this->row($second->id)];
            $this->close();
            app(ReopenCashSession::class)->handle($first->id, 9);

            // Assert
            $this->assertSame($before, $afterRefusals);
            $expected = [
                'status' => 'open',
                'open_guard' => 1,
                'closed_at' => null,
                'closed_by' => null,
                'cash_sales_in_cents' => 0,
                'expected_in_cents' => null,
                'counted_in_cents' => null,
                'difference_in_cents' => null,
                'carry_over_in_cents' => null,
                'closing_note' => null,
                'reopened_at' => '2026-12-26 18:00:00',
                'reopened_by' => 9,
            ];
            $this->assertSame($expected, array_intersect_key($this->row($first->id), $expected));
        });
    }

    public function test_reopen_logs_the_cleared_values_without_free_text(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $session = $this->open(10_000);
            $this->close(9_000, 500);
            Log::spy();

            // Act
            app(ReopenCashSession::class)->handle($session->id, 9);

            // Assert
            Log::shouldHaveReceived('info')->once()->withArgs(fn (string $event, array $context): bool => $event === 'cashier_session_reopened'
                && $context['cash_session_id'] === $session->id
                && $context['expected_in_cents'] === 10_000
                && $context['counted_in_cents'] === 9_000
                && $context['difference_in_cents'] === -1_000
                && $context['carry_over_in_cents'] === 500
                && ! in_array('Till note', $context, true));
        });
    }

    public function test_removal_logs_who_removed_the_movement(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $session = $this->open();
            $movement = $this->move(CashMovementKind::Withdrawal, 300);
            Log::spy();

            // Act
            app(DeleteCashMovement::class)->handle($movement->id, 9);

            // Assert
            Log::shouldHaveReceived('info')->once()->with('cashier_movement_removed', [
                'cash_session_id' => $session->id,
                'cash_movement_id' => $movement->id,
                'user_id' => 9,
                'kind' => 'withdrawal',
                'amount_in_cents' => 300,
            ]);
        });
    }

    public function test_show_lists_the_movements_newest_first(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $session = $this->open();
            $older = $this->move(CashMovementKind::Supply, 100);
            $removed = $this->move(CashMovementKind::Withdrawal, 200);
            $newer = $this->move(CashMovementKind::Advance, 300);
            $returned = app(DeleteCashMovement::class)->handle($removed->id, 9);

            // Act
            $shown = app(ShowCashSession::class)->handle($session->id);

            // Assert
            $this->assertEquals($removed, $returned);
            $this->assertSame([$newer->toArray(), $older->toArray()], $shown->movements?->toArray());
        });
    }

    public function test_last_carry_over_comes_from_the_newest_closed_session(): void
    {
        $this->inUnit(function (): void {
            // Arrange
            $withoutSessions = app(ShowLastCarryOver::class)->handle();
            $this->open();
            $this->close(carryOverInCents: 500);
            $this->open();
            $this->close(carryOverInCents: 800);
            $this->open();

            // Act
            $carryOver = app(ShowLastCarryOver::class)->handle();

            // Assert
            $this->assertSame(0, $withoutSessions);
            $this->assertSame(800, $carryOver);
        });
    }

    private function inUnit(Closure $test): void
    {
        app(CurrentTenant::class)->run(User::factory()->create()->tenant_id, $test);
    }

    /** @return array<string, mixed> the row as the database holds it */
    private function row(int $id): array
    {
        return (array) CashSession::query()->whereKey($id)->toBase()->sole();
    }

    private function open(int $openingInCents = 10_000): CashSessionData
    {
        return app(OpenCashSession::class)->handle(new OpenCashSessionData(opening_in_cents: $openingInCents), '2026-12-26', 7);
    }

    private function close(int $countedInCents = 9_000, int $carryOverInCents = 0): CashSessionData
    {
        return app(CloseCashSession::class)->handle(new CloseCashSessionData($countedInCents, $carryOverInCents, 'Till note'), 0, 8);
    }

    private function move(CashMovementKind $kind, int $amountInCents): CashMovementData
    {
        return app(StoreCashMovement::class)->handle(new StoreCashMovementData(
            kind: $kind,
            amount_in_cents: $amountInCents,
            description: 'Free text',
            staff_id: null,
            one_off_expense_id: null,
            occurred_on: '2026-12-26',
            created_by: 7,
        ));
    }

    /** @param class-string<Throwable> $expected */
    private function catching(string $expected, Closure $act): Throwable
    {
        try {
            $act();
        } catch (Throwable $exception) {
            $this->assertInstanceOf($expected, $exception);

            return $exception;
        }
        $this->fail("{$expected} was not thrown.");
    }
}

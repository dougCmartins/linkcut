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
use Domain\Cashier\Actions\ShowCashSession;
use Domain\Cashier\Actions\ShowLastCarryOver;
use Domain\Cashier\Actions\StoreCashMovement;
use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Data\CloseCashSessionData;
use Domain\Cashier\Data\OpenCashSessionData;
use Domain\Cashier\Data\StoreCashMovementData;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Exceptions\CashMovementNotFoundException;
use Domain\Cashier\Exceptions\CashSessionNotFoundException;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Identity\Models\User;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Throwable;

final class CashModelTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_models_are_scoped_by_tenant(): void
    {
        // Arrange
        [$tenantA, $foreign] = $this->twoUnits();

        app(CurrentTenant::class)->run($tenantA, function () use ($foreign): void {
            $mine = $this->open();
            $myMovement = $this->move(CashMovementKind::Supply, 100);

            // Act
            $sessions = CashSession::query()->pluck('id')->all();
            $movements = CashMovement::query()->pluck('id')->all();
            $foreignSession = CashSession::query()->find($foreign['closed']);
            $foreignMovement = CashMovement::query()->find($foreign['open_movement']);

            // Assert
            $this->assertSame([$mine->id], $sessions);
            $this->assertSame([$myMovement->id], $movements);
            $this->assertNull($foreignSession);
            $this->assertNull($foreignMovement);
        });
    }

    public function test_actions_do_not_reach_another_tenant(): void
    {
        // Arrange
        [$tenantA, $foreign, $tenantB] = $this->twoUnits();
        $rowsOfB = fn (): array => app(CurrentTenant::class)->run($tenantB, static fn (): array => [
            CashSession::query()->orderBy('id')->toBase()->get()->all(),
            CashMovement::query()->orderBy('id')->toBase()->get()->all(),
        ]);
        $before = $rowsOfB();

        // Act
        [$open, $carryOver] = app(CurrentTenant::class)->run($tenantA, function () use ($foreign): array {
            foreach ([$foreign['closed'], $foreign['open']] as $id) {
                $this->catching(CashSessionNotFoundException::class, fn () => app(FindCashSession::class)->handle($id));
                $this->catching(CashSessionNotFoundException::class, fn () => app(ShowCashSession::class)->handle($id));
                $this->catching(CashSessionNotFoundException::class, fn () => app(ReopenCashSession::class)->handle($id, 7));
            }
            $this->catching(CashMovementNotFoundException::class, fn () => app(DeleteCashMovement::class)->handle($foreign['open_movement'], 7));

            return [app(FindOpenCashSession::class)->handle(), app(ShowLastCarryOver::class)->handle()];
        });

        // Assert
        $this->assertNull($open);
        $this->assertSame(0, $carryOver);
        $this->assertEquals($before, $rowsOfB());
    }

    /**
     * Unit B has a closed session that left money and an open one with a movement; unit A has nothing.
     *
     * @return array{0: int, 1: array{closed: int, open: int, open_movement: int}, 2: int}
     */
    private function twoUnits(): array
    {
        $tenantA = User::factory()->create()->tenant_id;
        $tenantB = User::factory()->create()->tenant_id;
        $foreign = app(CurrentTenant::class)->run($tenantB, function (): array {
            $this->open();
            $closed = $this->close(carryOverInCents: 2_000);

            return [
                'closed' => $closed->id,
                'open' => $this->open()->id,
                'open_movement' => $this->move(CashMovementKind::Withdrawal, 300)->id,
            ];
        });

        return [$tenantA, $foreign, $tenantB];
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

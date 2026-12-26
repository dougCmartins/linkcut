<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\FindOpenCashSession;
use Domain\Cashier\Actions\StoreCashMovement;
use Domain\Cashier\Data\StoreCashMovementData;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Exceptions\CashSessionNotOpenException;
use Domain\Finance\Actions\CreateOneOffExpense;
use Domain\Finance\Data\OneOffExpenseInputData;
use Domain\Orchestrator\Cashier\Data\AddCashMovementData;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Records a movement in the open session. An expense also becomes a one-off expense: both are written, or none. */
final class AddCashMovement
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly FindOpenCashSession $findOpen,
        private readonly FindStaffById $findStaff,
        private readonly CreateOneOffExpense $createExpense,
        private readonly StoreCashMovement $storeMovement,
        private readonly ShowCurrentCashier $showCurrent,
        private readonly TenantClock $clock,
    ) {}

    public function handle(AddCashMovementData $data): CashierData
    {
        $this->assertOperator->handle();

        DB::transaction(function () use ($data): void {
            if ($this->findOpen->handle(lock: true) === null) {
                throw new CashSessionNotOpenException;
            }

            $today = $this->clock->today()->toDateString();
            $this->storeMovement->handle(new StoreCashMovementData(
                kind: $data->kind,
                amount_in_cents: $data->amount_in_cents,
                description: $data->description,
                staff_id: $data->kind === CashMovementKind::Advance ? $this->activeStaffId((int) $data->staff_id) : null,
                one_off_expense_id: $data->kind === CashMovementKind::Expense ? $this->createExpense($data, $today) : null,
                occurred_on: $today,
                created_by: (int) Auth::id(),
            ));
        });

        return $this->showCurrent->handle();
    }

    /** FindStaffById also returns who was removed, deactivated or lent to another unit: none of them gets an advance here. */
    private function activeStaffId(int $staffId): int
    {
        $staff = $this->findStaff->handle(new StaffIdData(id: $staffId));
        if (! $staff->active || $staff->removed_at !== null) {
            throw new StaffNotFoundException;
        }

        return $staff->id;
    }

    private function createExpense(AddCashMovementData $data, string $today): int
    {
        return $this->createExpense->handle(new OneOffExpenseInputData(
            description: (string) $data->description,
            amount_in_cents: $data->amount_in_cents,
            date: $today,
        ))->id;
    }
}

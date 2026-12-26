<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\DeleteCashMovement;
use Domain\Finance\Actions\DeleteOneOffExpense;
use Domain\Finance\Data\ExpenseIdData;
use Domain\Finance\Exceptions\ExpenseNotFoundException;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Removes a movement of the open session, and the one-off expense it created. */
final class RemoveCashMovement
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly DeleteCashMovement $deleteMovement,
        private readonly DeleteOneOffExpense $deleteExpense,
        private readonly ShowCurrentCashier $showCurrent,
    ) {}

    public function handle(int $movementId): CashierData
    {
        $this->assertOperator->handle();

        DB::transaction(function () use ($movementId): void {
            $removed = $this->deleteMovement->handle($movementId, (int) Auth::id());
            if ($removed->one_off_expense_id === null) {
                return;
            }

            try {
                $this->deleteExpense->handle(new ExpenseIdData(id: $removed->one_off_expense_id));
            } catch (ExpenseNotFoundException) {
                // Already removed in the expenses screen: nothing left to undo.
            }
        });

        // After the commit: DeleteCashMovement reads before its lock, and under MySQL's REPEATABLE READ that snapshot
        // could miss a movement recorded meanwhile.
        return $this->showCurrent->handle();
    }
}

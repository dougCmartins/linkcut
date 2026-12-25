<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\StoreCashMovementData;
use Domain\Cashier\Exceptions\CashSessionNotOpenException;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashMovementMapper;
use Illuminate\Support\Facades\Log;

/** Records a movement in the open session. The caller opens the transaction that holds the lock. */
final class StoreCashMovement
{
    public function handle(StoreCashMovementData $data): CashMovementData
    {
        $session = CashSession::query()->open()->lockForUpdate()->first() ?? throw new CashSessionNotOpenException;

        $movement = CashMovement::query()->create([
            'cash_session_id' => $session->id,
            'kind' => $data->kind,
            'amount_in_cents' => $data->amount_in_cents,
            'description' => $data->description,
            'staff_id' => $data->staff_id,
            'one_off_expense_id' => $data->one_off_expense_id,
            'occurred_on' => $data->occurred_on,
            'created_by' => $data->created_by,
        ]);

        Log::info('cashier_movement_created', [
            'cash_session_id' => $session->id,
            'cash_movement_id' => $movement->id,
            'user_id' => $data->created_by,
            'kind' => $movement->kind->value,
            'amount_in_cents' => $movement->amount_in_cents,
        ]);

        return CashMovementMapper::toData($movement);
    }
}

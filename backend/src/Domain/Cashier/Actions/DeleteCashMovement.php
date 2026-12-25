<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Exceptions\CashMovementNotFoundException;
use Domain\Cashier\Exceptions\CashSessionClosedException;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashMovementMapper;
use Illuminate\Support\Facades\Log;

/** Removes a movement of an open session and returns it. The caller opens the transaction that holds the lock. */
final class DeleteCashMovement
{
    public function handle(int $id, int $userId): CashMovementData
    {
        $movement = CashMovement::query()->find($id) ?? throw new CashMovementNotFoundException;
        $session = CashSession::query()->whereKey($movement->cash_session_id)->lockForUpdate()->first()
            ?? throw new CashMovementNotFoundException;
        if ($session->status === CashSessionStatus::Closed) {
            throw new CashSessionClosedException($session->id, $session->business_date->toDateString());
        }

        // The movement was read before the lock: a request that waited here may find it already removed.
        if (CashMovement::query()->whereKey($id)->delete() === 0) {
            throw new CashMovementNotFoundException;
        }

        Log::info('cashier_movement_removed', [
            'cash_session_id' => $session->id,
            'cash_movement_id' => $movement->id,
            'user_id' => $userId,
            'kind' => $movement->kind->value,
            'amount_in_cents' => $movement->amount_in_cents,
        ]);

        return CashMovementMapper::toData($movement);
    }
}

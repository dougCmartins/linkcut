<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Exceptions\CashSessionAlreadyOpenException;
use Domain\Cashier\Exceptions\CashSessionNotFoundException;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashSessionMapper;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

/** Reopens a closed session and clears its closing; the cleared values stay in the log. The caller opens the transaction. */
final class ReopenCashSession
{
    public function handle(int $id, int $userId): CashSessionData
    {
        $session = CashSession::query()->whereKey($id)->lockForUpdate()->first() ?? throw new CashSessionNotFoundException;
        if ($session->status === CashSessionStatus::Open) {
            throw new CashSessionAlreadyOpenException;
        }
        $closing = $session->only([
            'closed_by',
            'cash_sales_in_cents',
            'expected_in_cents',
            'counted_in_cents',
            'difference_in_cents',
            'carry_over_in_cents',
        ]);
        $closedAt = $session->closed_at?->toIso8601String();

        try {
            $session->update([
                'status' => CashSessionStatus::Open,
                'open_guard' => 1,
                'closed_at' => null,
                'closed_by' => null,
                'cash_sales_in_cents' => 0,
                'expected_in_cents' => null,
                'counted_in_cents' => null,
                'difference_in_cents' => null,
                'carry_over_in_cents' => null,
                'closing_note' => null,
                'reopened_at' => now(),
                'reopened_by' => $userId,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new CashSessionAlreadyOpenException;
        }

        Log::info('cashier_session_reopened', [
            'cash_session_id' => $session->id,
            'user_id' => $userId,
            'closed_at' => $closedAt,
            ...$closing,
        ]);

        return CashSessionMapper::toData($session);
    }
}

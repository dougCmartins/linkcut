<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Data\OpenCashSessionData;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Exceptions\CashSessionAlreadyOpenException;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashSessionMapper;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

/** Opens the cash session of the current unit. The unique (tenant_id, open_guard) decides who wins a race. */
final class OpenCashSession
{
    public function handle(OpenCashSessionData $data, string $businessDate, int $userId): CashSessionData
    {
        try {
            $session = CashSession::query()->create([
                'status' => CashSessionStatus::Open,
                'open_guard' => 1,
                'business_date' => $businessDate,
                'opening_in_cents' => $data->opening_in_cents,
                'note' => $data->note,
                'opened_at' => now(),
                'opened_by' => $userId,
                'cash_sales_in_cents' => 0,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new CashSessionAlreadyOpenException;
        }

        Log::info('cashier_session_opened', [
            'cash_session_id' => $session->id,
            'user_id' => $userId,
            'opening_in_cents' => $session->opening_in_cents,
        ]);

        return CashSessionMapper::toData($session);
    }
}

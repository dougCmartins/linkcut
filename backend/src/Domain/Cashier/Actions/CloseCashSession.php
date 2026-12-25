<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Data\CloseCashSessionData;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Exceptions\CashSessionNotOpenException;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashSessionMapper;
use Domain\Cashier\Support\CashSessionTotals;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Closes the open session with the counted money. The caller opens the transaction, and the lock on the session must
 * be its first read: under MySQL's REPEATABLE READ an earlier plain read fixes the snapshot, and the sum of the
 * movements would miss the ones committed while waiting for the lock.
 */
final class CloseCashSession
{
    public function handle(CloseCashSessionData $data, int $cashSalesInCents, int $userId): CashSessionData
    {
        $session = CashSession::query()->open()->lockForUpdate()->first() ?? throw new CashSessionNotOpenException;
        if ($data->carry_over_in_cents > $data->counted_in_cents) {
            throw new InvalidArgumentException('Carry over may not be above the counted amount.');
        }

        $totals = CashSessionTotals::compute($session->opening_in_cents, $cashSalesInCents, $this->sumByKind($session));

        $session->update([
            'status' => CashSessionStatus::Closed,
            'open_guard' => null,
            'closed_at' => now(),
            'closed_by' => $userId,
            'cash_sales_in_cents' => $cashSalesInCents,
            'expected_in_cents' => $totals->expected_in_cents,
            'counted_in_cents' => $data->counted_in_cents,
            'difference_in_cents' => $data->counted_in_cents - $totals->expected_in_cents,
            'carry_over_in_cents' => $data->carry_over_in_cents,
            'closing_note' => $data->closing_note,
        ]);

        Log::info('cashier_session_closed', [
            'cash_session_id' => $session->id,
            'user_id' => $userId,
            'expected_in_cents' => $session->expected_in_cents,
            'counted_in_cents' => $session->counted_in_cents,
            'difference_in_cents' => $session->difference_in_cents,
        ]);

        return CashSessionMapper::toData($session);
    }

    /** @return array<string, int> */
    private function sumByKind(CashSession $session): array
    {
        return $session->movements()
            ->selectRaw('kind, sum(amount_in_cents) as total')
            ->groupBy('kind')
            ->toBase()
            ->pluck('total', 'kind')
            ->map(static fn (mixed $total): int => (int) $total)
            ->all();
    }
}

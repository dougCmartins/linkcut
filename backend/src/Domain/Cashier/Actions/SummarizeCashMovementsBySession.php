<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Models\CashMovement;

/** Total of each kind of movement in each of the given sessions, in one grouped query. */
final class SummarizeCashMovementsBySession
{
    /**
     * @param  list<int>  $sessionIds
     * @return array<int, array<string, int>> session id => CashMovementKind value => cents; without movements, no entry
     */
    public function handle(array $sessionIds): array
    {
        if (empty($sessionIds)) {
            return [];
        }

        $rows = CashMovement::query()
            ->whereIn('cash_session_id', $sessionIds)
            ->selectRaw('cash_session_id, kind, sum(amount_in_cents) as total')
            ->groupBy('cash_session_id', 'kind')
            ->toBase()
            ->get();

        $sums = [];
        foreach ($rows as $row) {
            $sums[(int) $row->cash_session_id][(string) $row->kind] = (int) $row->total;
        }

        return $sums;
    }
}

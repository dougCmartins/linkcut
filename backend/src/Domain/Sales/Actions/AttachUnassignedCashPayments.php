<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Models\TabPayment;
use Domain\Sales\Support\UnassignedCashPayments;

/**
 * Links the cash still outside any session to the session the caller already locked (R7). Two steps on purpose: the
 * ids are read first and the UPDATE then matches them by key, without a subquery on `tabs` — a cash session never
 * takes a lock on a tab (R11; ADR 0005, item 4). It still writes only where the session is NULL, so a payment that
 * found a session between the two steps is left alone. Repeating it changes nothing: the payments already have a
 * session and no longer match.
 */
final class AttachUnassignedCashPayments
{
    /** @return int how many payments joined the session */
    public function handle(int $cashSessionId, string $fromDate, bool $onlyThatDate): int
    {
        $ids = UnassignedCashPayments::query($fromDate, $onlyThatDate)
            ->orderBy('tab_payments.id')
            ->toBase()
            ->pluck('tab_payments.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($ids === []) {
            return 0;
        }

        return TabPayment::query()->whereKey($ids)->whereNull('cash_session_id')->update(['cash_session_id' => $cashSessionId]);
    }
}

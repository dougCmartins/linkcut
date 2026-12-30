<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Exceptions\CashSessionClosedException;
use Domain\Cashier\Models\CashSession;

/**
 * Refuses the call when any of the given sessions is closed: what a closed cash register holds cannot change until it
 * is reopened. The ids come from the caller (the cash sessions of the payments of a tab, for instance), and the rows
 * are read with a lock, so the caller must already hold the locks that come before the cash register (appointment,
 * then tab — R11 of the spec, item 4 of the ADR 0005). One query, or none when the list is empty.
 */
final class AssertCashSessionsOpen
{
    /** @param list<int> $cashSessionIds */
    public function handle(array $cashSessionIds): void
    {
        if ($cashSessionIds === []) {
            return;
        }

        $sessions = CashSession::query()->whereKey($cashSessionIds)->orderBy('id')->lockForUpdate()->get();
        foreach ($sessions as $session) {
            if ($session->status === CashSessionStatus::Closed) {
                throw new CashSessionClosedException($session->id, $session->business_date->toDateString());
            }
        }
    }
}

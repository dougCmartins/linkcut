<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashSessionMapper;

/** The open cash session of the current unit, or null. */
final class FindOpenCashSession
{
    public function handle(bool $lock = false): ?CashSessionData
    {
        $query = CashSession::query()->open();
        if ($lock) {
            $query->lockForUpdate();
        }

        $session = $query->first();

        return $session !== null ? CashSessionMapper::toData($session) : null;
    }
}

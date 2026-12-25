<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Exceptions\CashSessionNotFoundException;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashSessionMapper;

/** A cash session of the current unit by id, without its movements. */
final class FindCashSession
{
    public function handle(int $id, bool $lock = false): CashSessionData
    {
        $query = CashSession::query()->whereKey($id);
        if ($lock) {
            $query->lockForUpdate();
        }
        $session = $query->first() ?? throw new CashSessionNotFoundException;

        return CashSessionMapper::toData($session);
    }
}

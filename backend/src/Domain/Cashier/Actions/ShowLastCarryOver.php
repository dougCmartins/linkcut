<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashSession;

/** What the last closed session left for the next one, in cents; 0 when there is none. */
final class ShowLastCarryOver
{
    public function handle(): int
    {
        return (int) CashSession::query()
            ->where('status', CashSessionStatus::Closed)
            ->orderByDesc('id')
            ->value('carry_over_in_cents');
    }
}

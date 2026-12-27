<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashMovementMapper;
use Domain\Cashier\Support\CashSessionMapper;
use Spatie\LaravelData\DataCollection;

/** Every cash session of the current unit with its movements, oldest first, in two queries (LGPD export). */
final class ListAllCashSessions
{
    /** @return list<CashSessionData> */
    public function handle(): array
    {
        return CashSession::query()
            ->with('movements')
            ->orderBy('id')
            ->get()
            ->map(static fn (CashSession $session): CashSessionData => CashSessionMapper::toData(
                $session,
                new DataCollection(CashMovementData::class, $session->movements
                    ->sortBy('id')
                    ->map(static fn (CashMovement $movement): CashMovementData => CashMovementMapper::toData($movement))
                    ->values()
                    ->all()),
            ))
            ->all();
    }
}

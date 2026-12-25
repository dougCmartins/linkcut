<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Exceptions\CashSessionNotFoundException;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashMovementMapper;
use Domain\Cashier\Support\CashSessionMapper;
use Spatie\LaravelData\DataCollection;

/** A cash session with its movements, newest first. */
final class ShowCashSession
{
    public function handle(int $id): CashSessionData
    {
        $session = CashSession::query()->find($id) ?? throw new CashSessionNotFoundException;
        $movements = $session->movements()->orderByDesc('id')->get()
            ->map(static fn (CashMovement $movement): CashMovementData => CashMovementMapper::toData($movement))
            ->all();

        return CashSessionMapper::toData($session, new DataCollection(CashMovementData::class, $movements));
    }
}

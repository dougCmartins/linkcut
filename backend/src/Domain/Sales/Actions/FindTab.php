<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;

/**
 * A tab with its items and payments. The lock of `$data` is on the tab row only: locking the lines of a tab that has
 * none takes the gap of the index in MySQL, and two inserts into new tabs would deadlock. `$lockLines` also locks the
 * items and payments, for closing: when the caller has read something before, a plain read (REPEATABLE READ) would
 * return them as they were at that first read, not the last committed ones.
 */
final class FindTab
{
    public function handle(TabIdData $data, bool $lockLines = false): TabData
    {
        $tab = Tab::query()->whereKey($data->id)
            ->when($data->lock, fn ($query) => $query->lockForUpdate())
            ->first() ?? throw new TabNotFoundException;
        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')
            ->when($lockLines, fn ($query) => $query->lockForUpdate())
            ->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')
            ->when($lockLines, fn ($query) => $query->lockForUpdate())
            ->get();

        return TabData::fromModels($tab, $items, $payments);
    }
}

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
 * A tab with its items and payments. With a lock, all three reads are locking ones: in MySQL (REPEATABLE READ) a plain
 * read would return the items as they were at the first read of the transaction, not the last committed ones.
 */
final class FindTab
{
    public function handle(TabIdData $data): TabData
    {
        $tab = Tab::query()->whereKey($data->id)
            ->when($data->lock, fn ($query) => $query->lockForUpdate())
            ->first() ?? throw new TabNotFoundException;
        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')
            ->when($data->lock, fn ($query) => $query->lockForUpdate())
            ->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')
            ->when($data->lock, fn ($query) => $query->lockForUpdate())
            ->get();

        return TabData::fromModels($tab, $items, $payments);
    }
}

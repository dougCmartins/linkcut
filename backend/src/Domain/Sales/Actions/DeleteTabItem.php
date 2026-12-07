<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Sales\Exceptions\TabItemNotFoundException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;

final class DeleteTabItem
{
    public function handle(int $tabId, int $itemId): TabData
    {
        $tab = Tab::query()->find($tabId) ?? throw new TabNotFoundException;
        if ($tab->status === TabStatus::Closed) {
            throw new TabClosedException;
        }

        $item = TabItem::query()->where('tab_id', $tabId)->whereKey($itemId)->first()
            ?? throw new TabItemNotFoundException;
        $item->delete();

        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab->fresh(), $items, $payments);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;

final class FindTab
{
    public function handle(TabIdData $data): TabData
    {
        $query = Tab::query()->whereKey($data->id);
        if ($data->lock) {
            $query->lockForUpdate();
        }
        $tab = $query->first() ?? throw new TabNotFoundException;
        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab, $items, $payments);
    }
}

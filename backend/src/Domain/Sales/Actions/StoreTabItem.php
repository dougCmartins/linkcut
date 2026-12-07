<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\StoreTabItemData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;

final class StoreTabItem
{
    public function handle(StoreTabItemData $data): TabData
    {
        $tab = Tab::query()->find($data->tab_id) ?? throw new TabNotFoundException;
        if ($tab->status === TabStatus::Closed) {
            throw new TabClosedException;
        }

        TabItem::query()->create([
            'tab_id' => $tab->id,
            'kind' => $data->kind,
            'ref_id' => $data->ref_id,
            'name' => $data->name,
            'quantity' => $data->quantity,
            'list_price_in_cents' => $data->list_price_in_cents,
            'charged_in_cents' => $data->charged_in_cents,
            'is_courtesy' => false,
            'discount_in_cents' => 0,
            'tab_discount_share_in_cents' => 0,
            'cost_in_cents' => $data->cost_in_cents,
        ]);

        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab->fresh(), $items, $payments);
    }
}

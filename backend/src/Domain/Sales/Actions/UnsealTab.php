<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;

final class UnsealTab
{
    public function handle(int $tabId): TabData
    {
        $tab = Tab::query()->find($tabId) ?? throw new TabNotFoundException;
        $tab->fill([
            'status' => TabStatus::Open,
            'closed_at' => null,
            'closed_by' => null,
        ]);
        $tab->save();

        // The split of the tab discount belongs to the closing: an open tab carries no share.
        TabItem::query()->where('tab_id', $tab->id)->where('tab_discount_share_in_cents', '!=', 0)
            ->update(['tab_discount_share_in_cents' => 0]);

        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab->fresh(), $items, $payments);
    }
}

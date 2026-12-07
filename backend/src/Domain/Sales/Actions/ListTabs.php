<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;

final class ListTabs
{
    /**
     * @return list<TabData>
     */
    public function handle(?TabStatus $status = null, ?string $date = null): array
    {
        $query = Tab::query()->orderByDesc('id');
        if ($status !== null) {
            $query->where('status', $status);
        }
        if ($date !== null) {
            $query->whereDate('date', $date);
        }

        $tabs = $query->get();
        if ($tabs->isEmpty()) {
            return [];
        }

        $ids = $tabs->pluck('id')->all();
        $itemsByTab = TabItem::query()->whereIn('tab_id', $ids)->orderBy('id')->get()->groupBy('tab_id');
        $paymentsByTab = TabPayment::query()->whereIn('tab_id', $ids)->orderBy('id')->get()->groupBy('tab_id');

        return $tabs->map(function (Tab $tab) use ($itemsByTab, $paymentsByTab): TabData {
            return TabData::fromModels(
                $tab,
                $itemsByTab->get($tab->id, collect()),
                $paymentsByTab->get($tab->id, collect()),
            );
        })->all();
    }
}

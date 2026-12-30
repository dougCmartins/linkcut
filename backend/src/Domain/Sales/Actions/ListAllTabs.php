<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Models\Tab;

/** Every tab of the current unit with its items and payments, oldest first, in three queries (LGPD export). */
final class ListAllTabs
{
    /** @return list<TabData> */
    public function handle(): array
    {
        return Tab::query()
            ->with([
                'items' => fn ($items) => $items->orderBy('id'),
                'payments' => fn ($payments) => $payments->orderBy('id'),
            ])
            ->orderBy('id')
            ->get()
            ->map(static fn (Tab $tab): TabData => TabData::fromModels($tab, $tab->items, $tab->payments))
            ->all();
    }
}

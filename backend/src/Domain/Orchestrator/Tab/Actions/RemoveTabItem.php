<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Sales\Actions\DeleteTabItem;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Illuminate\Support\Facades\DB;

/** Takes an item off an open tab. */
final class RemoveTabItem
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly AssertCanManageTab $assertCanManage,
        private readonly DeleteTabItem $deleteItem,
    ) {}

    public function handle(TabIdData $id, int $itemId): TabData
    {
        return DB::transaction(function () use ($id, $itemId): TabData {
            // The lock comes first: the checks below must see the tab as it is once any other change is done.
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            $this->assertCanManage->handle($tab);

            return $this->deleteItem->handle($tab->id, $itemId);
        });
    }
}

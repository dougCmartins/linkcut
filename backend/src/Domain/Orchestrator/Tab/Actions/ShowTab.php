<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Sales\Actions\FindTab;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;

/** One tab with its items and payments, for who may manage it. */
final class ShowTab
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly AssertCanManageTab $assertCanManage,
    ) {}

    public function handle(TabIdData $id): TabData
    {
        $tab = $this->findTab->handle(new TabIdData(id: $id->id));
        $this->assertCanManage->handle($tab);

        return $tab;
    }
}

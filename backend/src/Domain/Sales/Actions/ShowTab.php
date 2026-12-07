<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;

final class ShowTab
{
    public function __construct(private readonly FindTab $find) {}

    public function handle(TabIdData $data): TabData
    {
        return $this->find->handle(new TabIdData(id: $data->id, lock: false));
    }
}

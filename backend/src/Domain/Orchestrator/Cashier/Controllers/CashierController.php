<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Controllers;

use Domain\Orchestrator\Cashier\Actions\OpenCashier;
use Domain\Orchestrator\Cashier\Actions\ShowCurrentCashier;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Domain\Orchestrator\Cashier\Data\OpenCashierData;

final class CashierController
{
    public function current(ShowCurrentCashier $action): CashierData
    {
        return $action->handle();
    }

    public function open(OpenCashierData $data, OpenCashier $action): CashierData
    {
        return $action->handle($data);
    }
}

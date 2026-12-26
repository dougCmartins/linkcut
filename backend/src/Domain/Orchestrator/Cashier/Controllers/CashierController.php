<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Controllers;

use Domain\Orchestrator\Cashier\Actions\AddCashMovement;
use Domain\Orchestrator\Cashier\Actions\OpenCashier;
use Domain\Orchestrator\Cashier\Actions\RemoveCashMovement;
use Domain\Orchestrator\Cashier\Actions\ShowCurrentCashier;
use Domain\Orchestrator\Cashier\Data\AddCashMovementData;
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

    public function addMovement(AddCashMovementData $data, AddCashMovement $action): CashierData
    {
        return $action->handle($data);
    }

    public function removeMovement(int $movementId, RemoveCashMovement $action): CashierData
    {
        return $action->handle($movementId);
    }
}

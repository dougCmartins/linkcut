<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Controllers;

use Domain\Orchestrator\Cashier\Actions\AddCashMovement;
use Domain\Orchestrator\Cashier\Actions\CloseCashier;
use Domain\Orchestrator\Cashier\Actions\IncludeUnassignedCashPayments;
use Domain\Orchestrator\Cashier\Actions\ListCashierHistory;
use Domain\Orchestrator\Cashier\Actions\ListCashierMovements;
use Domain\Orchestrator\Cashier\Actions\OpenCashier;
use Domain\Orchestrator\Cashier\Actions\RemoveCashMovement;
use Domain\Orchestrator\Cashier\Actions\ReopenCashier;
use Domain\Orchestrator\Cashier\Actions\ShowCashSessionDetail;
use Domain\Orchestrator\Cashier\Actions\ShowCurrentCashier;
use Domain\Orchestrator\Cashier\Data\AddCashMovementData;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Domain\Orchestrator\Cashier\Data\CashierHistoryPageData;
use Domain\Orchestrator\Cashier\Data\CashierPeriodData;
use Domain\Orchestrator\Cashier\Data\CashierSessionData;
use Domain\Orchestrator\Cashier\Data\CashMovementPageData;
use Domain\Orchestrator\Cashier\Data\CashMovementQueryData;
use Domain\Orchestrator\Cashier\Data\CloseCashierData;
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

    public function includeUnassigned(IncludeUnassignedCashPayments $action): CashierData
    {
        return $action->handle();
    }

    public function close(CloseCashierData $data, CloseCashier $action): CashierSessionData
    {
        return $action->handle($data);
    }

    public function reopen(int $id, ReopenCashier $action): CashierData
    {
        return $action->handle($id);
    }

    public function sessions(CashierPeriodData $data, ListCashierHistory $action): CashierHistoryPageData
    {
        return $action->handle($data);
    }

    public function session(int $id, ShowCashSessionDetail $action): CashierSessionData
    {
        return $action->handle($id);
    }

    public function movements(CashMovementQueryData $data, ListCashierMovements $action): CashMovementPageData
    {
        return $action->handle($data);
    }
}

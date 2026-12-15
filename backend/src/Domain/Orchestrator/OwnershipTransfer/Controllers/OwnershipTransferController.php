<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Controllers;

use Domain\Identity\Data\UserPasswordConfirmationData;
use Domain\Orchestrator\OwnershipTransfer\Actions\AcceptOwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Actions\CancelOwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Actions\DeclineOwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Actions\RequestOwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Actions\ShowOwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferStateData;
use Domain\Orchestrator\OwnershipTransfer\Data\RequestOwnershipTransferData;
use Illuminate\Http\JsonResponse;

final class OwnershipTransferController
{
    public function show(ShowOwnershipTransfer $action): OwnershipTransferStateData
    {
        return $action->handle();
    }

    public function store(RequestOwnershipTransferData $data, RequestOwnershipTransfer $action): JsonResponse
    {
        return response()->json($action->handle($data)->toArray(), 201);
    }

    /** 200, not the 201 a Data returned from a POST gets by default: nothing is created. */
    public function cancel(CancelOwnershipTransfer $action): JsonResponse
    {
        return response()->json($action->handle()->toArray());
    }

    /** 200 as well: the target's answer creates nothing. */
    public function accept(UserPasswordConfirmationData $data, AcceptOwnershipTransfer $action): JsonResponse
    {
        return response()->json($action->handle($data)->toArray());
    }

    public function decline(DeclineOwnershipTransfer $action): JsonResponse
    {
        return response()->json($action->handle()->toArray());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Controllers;

use Domain\Orchestrator\CreateAppointment\Actions\CreateAppointmentByStaff;
use Domain\Orchestrator\CreateAppointment\Actions\ListPanelFreeTimes;
use Domain\Orchestrator\CreateAppointment\Data\CreateAppointmentData;
use Domain\Orchestrator\CreateAppointment\Data\PanelFreeTimesData;
use Domain\Orchestrator\CreateAppointment\Data\PanelFreeTimesQueryData;
use Illuminate\Http\JsonResponse;

final class CreateAppointmentController
{
    public function freeTimes(PanelFreeTimesQueryData $query, ListPanelFreeTimes $action): PanelFreeTimesData
    {
        return $action->handle($query);
    }

    public function store(CreateAppointmentData $data, CreateAppointmentByStaff $action): JsonResponse
    {
        return response()->json($action->handle($data)->toArray(), 201);
    }
}

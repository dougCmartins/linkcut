<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Controllers;

use Domain\Orchestrator\AppointmentSeries\Actions\CancelAppointmentSeries;
use Domain\Orchestrator\AppointmentSeries\Actions\CreateAppointmentSeries;
use Domain\Orchestrator\AppointmentSeries\Data\CancelSeriesData;
use Domain\Orchestrator\AppointmentSeries\Data\CreateSeriesData;
use Illuminate\Http\JsonResponse;

final class AppointmentSeriesController
{
    public function store(CreateSeriesData $data, CreateAppointmentSeries $action): JsonResponse
    {
        return response()->json($action->handle($data)->toArray(), 201);
    }

    /** Answers 200 (not the 201 Data gives POST): nothing is created (AC61). */
    public function cancel(CancelSeriesData $data, CancelAppointmentSeries $action): JsonResponse
    {
        return response()->json($action->handle($data)->toArray());
    }
}

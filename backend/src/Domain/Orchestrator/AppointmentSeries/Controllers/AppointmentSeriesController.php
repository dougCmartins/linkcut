<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Controllers;

use Domain\Orchestrator\AppointmentSeries\Actions\CreateAppointmentSeries;
use Domain\Orchestrator\AppointmentSeries\Data\CreateSeriesData;
use Illuminate\Http\JsonResponse;

final class AppointmentSeriesController
{
    public function store(CreateSeriesData $data, CreateAppointmentSeries $action): JsonResponse
    {
        return response()->json($action->handle($data)->toArray(), 201);
    }
}

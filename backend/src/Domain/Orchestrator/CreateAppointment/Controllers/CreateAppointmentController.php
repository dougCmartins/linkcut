<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Controllers;

use Domain\Orchestrator\CreateAppointment\Actions\CreateAppointmentByStaff;
use Domain\Orchestrator\CreateAppointment\Actions\ListPanelFreeTimes;
use Domain\Orchestrator\CreateAppointment\Actions\SearchBookingClients;
use Domain\Orchestrator\CreateAppointment\Data\ClientSearchQueryData;
use Domain\Orchestrator\CreateAppointment\Data\CreateAppointmentData;
use Domain\Orchestrator\CreateAppointment\Data\PanelFreeTimesData;
use Domain\Orchestrator\CreateAppointment\Data\PanelFreeTimesQueryData;
use Domain\Schedule\Data\ClientSuggestionData;
use Illuminate\Http\JsonResponse;
use Spatie\LaravelData\DataCollection;

final class CreateAppointmentController
{
    public function freeTimes(PanelFreeTimesQueryData $query, ListPanelFreeTimes $action): PanelFreeTimesData
    {
        return $action->handle($query);
    }

    /** @return DataCollection<int, ClientSuggestionData> */
    public function clients(ClientSearchQueryData $query, SearchBookingClients $action): DataCollection
    {
        return $action->handle($query);
    }

    public function store(CreateAppointmentData $data, CreateAppointmentByStaff $action): JsonResponse
    {
        return response()->json($action->handle($data)->toArray(), 201);
    }
}

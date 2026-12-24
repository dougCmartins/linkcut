<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CancelAppointment\Controllers;

use Domain\Orchestrator\CancelAppointment\Actions\CancelAppointmentByStaff;
use Domain\Schedule\Data\BookingRequestIdData;
use Illuminate\Http\JsonResponse;

final class CancelAppointmentController
{
    /** Answers 200 with the BookingRequestData (not the 201 Data gives POST): nothing is created. */
    public function cancel(int $id, CancelAppointmentByStaff $action): JsonResponse
    {
        return response()->json($action->handle(BookingRequestIdData::from(BookingRequestIdData::validate(['id' => $id])))->toArray());
    }
}

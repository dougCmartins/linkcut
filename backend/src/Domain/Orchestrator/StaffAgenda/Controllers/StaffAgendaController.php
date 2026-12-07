<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffAgenda\Controllers;

use Domain\Orchestrator\StaffAgenda\Actions\PresentBookingRequests;
use Domain\Orchestrator\StaffAgenda\Actions\PresentTodayAgenda;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestQueryData;
use Spatie\LaravelData\DataCollection;

final class StaffAgendaController
{
    /** @return DataCollection<int, BookingRequestData> */
    public function requests(BookingRequestQueryData $data, PresentBookingRequests $action): DataCollection
    {
        return $action->handle($data);
    }

    /** @return DataCollection<int, BookingRequestData> */
    public function today(PresentTodayAgenda $action): DataCollection
    {
        return $action->handle();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Controllers;

use Domain\Orchestrator\CreateAppointment\Actions\ListPanelFreeTimes;
use Domain\Orchestrator\CreateAppointment\Data\PanelFreeTimesData;
use Domain\Orchestrator\CreateAppointment\Data\PanelFreeTimesQueryData;

final class CreateAppointmentController
{
    public function freeTimes(PanelFreeTimesQueryData $query, ListPanelFreeTimes $action): PanelFreeTimesData
    {
        return $action->handle($query);
    }
}

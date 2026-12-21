<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Controllers;

use Domain\Orchestrator\AgendaGrid\Actions\ShowAgendaGrid;
use Domain\Orchestrator\AgendaGrid\Data\AgendaGridData;
use Domain\Orchestrator\AgendaGrid\Data\AgendaGridQueryData;

final class AgendaGridController
{
    public function show(AgendaGridQueryData $data, ShowAgendaGrid $action): AgendaGridData
    {
        return $action->handle($data);
    }
}

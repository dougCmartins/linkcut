<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffAgenda\Actions;

use Domain\Schedule\Actions\ShowTodayAgenda;
use Domain\Schedule\Data\BookingRequestData;
use Spatie\LaravelData\DataCollection;

final class PresentTodayAgenda
{
    public function __construct(
        private readonly ResolveAgendaScope $resolveScope,
        private readonly ShowTodayAgenda $show,
    ) {}

    /** @return DataCollection<int, BookingRequestData> */
    public function handle(): DataCollection
    {
        return $this->show->handle($this->resolveScope->handle());
    }
}

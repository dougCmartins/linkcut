<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffAgenda\Actions;

use Domain\Schedule\Actions\ListBookingRequests;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestQueryData;
use Spatie\LaravelData\DataCollection;

final class PresentBookingRequests
{
    public function __construct(
        private readonly ResolveAgendaScope $resolveScope,
        private readonly ListBookingRequests $list,
    ) {}

    /** @return DataCollection<int, BookingRequestData> */
    public function handle(BookingRequestQueryData $query): DataCollection
    {
        return $this->list->handle($query, $this->resolveScope->handle());
    }
}

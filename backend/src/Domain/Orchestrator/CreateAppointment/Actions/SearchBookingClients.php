<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Actions;

use Domain\Orchestrator\CreateAppointment\Data\ClientSearchQueryData;
use Domain\Orchestrator\StaffAgenda\Actions\ResolveAgendaScope;
use Domain\Schedule\Actions\SearchBookingClients as SearchClientsOfTheUnit;
use Domain\Schedule\Data\ClientSuggestionData;
use Spatie\LaravelData\DataCollection;

/** Client suggestions for the panel, inside the agenda scope of the signed-in user (0004). */
final class SearchBookingClients
{
    public function __construct(
        private readonly ResolveAgendaScope $resolveScope,
        private readonly SearchClientsOfTheUnit $search,
    ) {}

    /** @return DataCollection<int, ClientSuggestionData> */
    public function handle(ClientSearchQueryData $query): DataCollection
    {
        return $this->search->handle($query->q, $this->resolveScope->handle());
    }
}

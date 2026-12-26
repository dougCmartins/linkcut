<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\ListCashSessions;
use Domain\Cashier\Actions\SummarizeCashMovementsBySession;
use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Data\ListCashSessionsData;
use Domain\Orchestrator\Cashier\Data\CashierHistoryPageData;
use Domain\Orchestrator\Cashier\Data\CashierPeriodData;
use Domain\Orchestrator\Cashier\Data\CashierSessionData;
use Domain\Tenant\Context\TenantClock;
use Spatie\LaravelData\DataCollection;

/**
 * The cash sessions of a period. The totals of the whole slice come from one query; only an open session (at most one
 * per unit) costs one more, for its cash sales.
 */
final class ListCashierHistory
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly ListCashSessions $listSessions,
        private readonly SummarizeCashMovementsBySession $summarizeMovements,
        private readonly PresentCashierSession $present,
        private readonly TenantClock $clock,
    ) {}

    public function handle(CashierPeriodData $data): CashierHistoryPageData
    {
        $this->assertOperator->handle();

        $slice = $this->listSessions->handle(new ListCashSessionsData(from: $data->from, to: $data->to, cursor: $data->cursor));
        $sessions = $slice->items->toCollection();
        $sums = $this->summarizeMovements->handle($sessions->pluck('id')->all());

        return new CashierHistoryPageData(
            today: $this->clock->today()->toDateString(),
            items: new DataCollection(CashierSessionData::class, $sessions
                ->map(fn (CashSessionData $session): CashierSessionData => $this->present->handle($session, $sums[$session->id] ?? []))
                ->all()),
            next_cursor: $slice->next_cursor,
        );
    }
}

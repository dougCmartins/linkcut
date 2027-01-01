<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\FindOpenCashSession;
use Domain\Cashier\Actions\ShowCashSession;
use Domain\Cashier\Actions\ShowLastCarryOver;
use Domain\Cashier\Data\CashSessionData;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Domain\Orchestrator\Cashier\Data\UnassignedCashData;
use Domain\Sales\Actions\SummarizeUnassignedCashPayments;
use Domain\Tenant\Context\TenantClock;

/** The cash register of the unit now: the open session, if any, and what the last closed one left. */
final class ShowCurrentCashier
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly FindOpenCashSession $findOpen,
        private readonly ShowCashSession $showSession,
        private readonly ShowLastCarryOver $showLastCarryOver,
        private readonly SummarizeUnassignedCashPayments $summarizeUnassigned,
        private readonly PresentCashierSession $present,
        private readonly TenantClock $clock,
    ) {}

    public function handle(): CashierData
    {
        $this->assertOperator->handle();

        $open = $this->findOpen->handle();

        return new CashierData(
            today: $this->clock->today()->toDateString(),
            session: $open === null ? null : $this->present->handle($this->showSession->handle($open->id)),
            suggested_opening_in_cents: $this->showLastCarryOver->handle(),
            unassigned: $this->unassignedOf($open),
        );
    }

    /**
     * The cash received outside the register that the open session would take (R6, R7): from tabs dated on or after
     * its business date, or exactly on it when the session was reopened. Without an open session there is no date to
     * count from, and nothing could take the money: zero, without a query.
     */
    private function unassignedOf(?CashSessionData $open): UnassignedCashData
    {
        if ($open === null) {
            return new UnassignedCashData(total_in_cents: 0, count: 0);
        }

        $unassigned = $this->summarizeUnassigned->handle($open->business_date, $open->reopened_at !== null);

        return new UnassignedCashData(total_in_cents: $unassigned->total_in_cents, count: $unassigned->count);
    }
}

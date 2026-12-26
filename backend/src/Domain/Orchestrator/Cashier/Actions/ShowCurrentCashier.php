<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\FindOpenCashSession;
use Domain\Cashier\Actions\ShowCashSession;
use Domain\Cashier\Actions\ShowLastCarryOver;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Domain\Tenant\Context\TenantClock;

/** The cash register of the unit now: the open session, if any, and what the last closed one left. */
final class ShowCurrentCashier
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly FindOpenCashSession $findOpen,
        private readonly ShowCashSession $showSession,
        private readonly ShowLastCarryOver $showLastCarryOver,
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
        );
    }
}

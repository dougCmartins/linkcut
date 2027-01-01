<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\ShowCashSession;
use Domain\Orchestrator\Cashier\Data\CashierSessionData;

/** Any cash session of the unit, open or closed, with its movements and its cash sales. */
final class ShowCashSessionDetail
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly ShowCashSession $showSession,
        private readonly PresentCashierSession $present,
    ) {}

    public function handle(int $sessionId): CashierSessionData
    {
        $this->assertOperator->handle();

        return $this->present->handle($this->showSession->handle($sessionId), withCashSales: true);
    }
}

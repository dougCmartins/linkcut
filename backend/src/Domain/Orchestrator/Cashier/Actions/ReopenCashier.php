<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\ReopenCashSession;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Reopens a closed session, which becomes the current one. Refused while another one is open. */
final class ReopenCashier
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly ReopenCashSession $reopenSession,
        private readonly ShowCurrentCashier $showCurrent,
    ) {}

    public function handle(int $sessionId): CashierData
    {
        $this->assertOperator->handle();

        return DB::transaction(function () use ($sessionId): CashierData {
            $this->reopenSession->handle($sessionId, (int) Auth::id());

            return $this->showCurrent->handle();
        });
    }
}

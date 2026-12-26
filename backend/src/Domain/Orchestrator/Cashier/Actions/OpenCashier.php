<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\OpenCashSession;
use Domain\Cashier\Data\OpenCashSessionData;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Domain\Orchestrator\Cashier\Data\OpenCashierData;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Opens the cash session of the unit, dated today in the unit timezone. */
final class OpenCashier
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly OpenCashSession $openSession,
        private readonly ShowCurrentCashier $showCurrent,
        private readonly TenantClock $clock,
    ) {}

    public function handle(OpenCashierData $data): CashierData
    {
        $this->assertOperator->handle();

        return DB::transaction(function () use ($data): CashierData {
            $this->openSession->handle(
                new OpenCashSessionData(opening_in_cents: $data->opening_in_cents, note: $data->note),
                $this->clock->today()->toDateString(),
                (int) Auth::id(),
            );

            return $this->showCurrent->handle();
        });
    }
}

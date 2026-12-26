<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\CloseCashSession;
use Domain\Cashier\Actions\FindOpenCashSession;
use Domain\Cashier\Actions\ShowCashSession;
use Domain\Cashier\Data\CloseCashSessionData;
use Domain\Cashier\Exceptions\CashSessionNotOpenException;
use Domain\Orchestrator\Cashier\Data\CashierSessionData;
use Domain\Orchestrator\Cashier\Data\CloseCashierData;
use Domain\Sales\Actions\SummarizeCashPaymentsBySession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Closes the open session with the counted money and records the cash sales it had. */
final class CloseCashier
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly FindOpenCashSession $findOpen,
        private readonly SummarizeCashPaymentsBySession $summarizeCashPayments,
        private readonly CloseCashSession $closeSession,
        private readonly ShowCashSession $showSession,
        private readonly PresentCashierSession $present,
    ) {}

    public function handle(CloseCashierData $data): CashierSessionData
    {
        $this->assertOperator->handle();

        return DB::transaction(function () use ($data): CashierSessionData {
            // The lock is the first read of the transaction: the sums below see everything committed before it.
            $open = $this->findOpen->handle(lock: true) ?? throw new CashSessionNotOpenException;

            $this->closeSession->handle(
                new CloseCashSessionData(
                    counted_in_cents: $data->counted_in_cents,
                    carry_over_in_cents: $data->carry_over_in_cents ?? 0,
                    closing_note: $data->closing_note,
                ),
                $this->summarizeCashPayments->handle($open->id)->total_in_cents,
                (int) Auth::id(),
            );

            return $this->present->handle($this->showSession->handle($open->id));
        });
    }
}

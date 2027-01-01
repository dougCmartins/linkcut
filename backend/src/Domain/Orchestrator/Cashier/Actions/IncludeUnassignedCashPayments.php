<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\FindOpenCashSession;
use Domain\Cashier\Exceptions\CashSessionNotOpenException;
use Domain\Orchestrator\Cashier\Data\CashierData;
use Domain\Sales\Actions\AttachUnassignedCashPayments;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * "Incluir no caixa": the cash received on tabs while no session was open joins the open one (R7). The session is
 * read with a lock first, so a closing cannot slip between the reading and the writing. Calling it again changes
 * nothing: what was attached no longer counts as outside the register.
 */
final class IncludeUnassignedCashPayments
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly FindOpenCashSession $findOpen,
        private readonly AttachUnassignedCashPayments $attach,
        private readonly ShowCurrentCashier $showCurrent,
    ) {}

    public function handle(): CashierData
    {
        $this->assertOperator->handle();

        DB::transaction(function (): void {
            $open = $this->findOpen->handle(lock: true) ?? throw new CashSessionNotOpenException;
            $reopened = $open->reopened_at !== null;
            $attached = $this->attach->handle($open->id, $open->business_date, $reopened);

            Log::info('cashier_unassigned_cash_included', [
                'cash_session_id' => $open->id,
                'business_date' => $open->business_date,
                'reopened' => $reopened,
                'user_id' => (int) Auth::id(),
                'payments' => $attached,
            ]);
        });

        return $this->showCurrent->handle();
    }
}

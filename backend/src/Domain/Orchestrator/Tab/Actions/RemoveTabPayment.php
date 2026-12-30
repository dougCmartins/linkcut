<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Cashier\Actions\AssertCashSessionsOpen;
use Domain\Sales\Actions\DeleteTabPayment;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\FindTabBookingId;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Schedule\Models\BookingRequest;
use Illuminate\Support\Facades\DB;

/**
 * Takes a payment off an open tab. Cash that is already in a closed cash session stays: the refusal is on the payment,
 * not on the tab, so the cash register has to be reopened first (ADR 0005, item 3).
 */
final class RemoveTabPayment
{
    public function __construct(
        private readonly FindTabBookingId $findBookingId,
        private readonly FindTab $findTab,
        private readonly AssertCanManageTab $assertCanManage,
        private readonly DeleteTabPayment $deletePayment,
        private readonly AssertCashSessionsOpen $assertCashSessionsOpen,
    ) {}

    public function handle(TabIdData $id, int $paymentId): TabData
    {
        $bookingId = $this->findBookingId->handle($id);

        return DB::transaction(function () use ($id, $paymentId, $bookingId): TabData {
            // Same lock order as "Concluir" (appointment, then tab), so the two cannot deadlock.
            if ($bookingId !== null) {
                BookingRequest::query()->lockForUpdate()->find($bookingId);
            }
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            $this->assertCanManage->handle($tab);
            // The payments come from the read above: the cash session is only looked up when this one has one.
            $this->assertCashSessionsOpen->handle($this->cashSessionOf($tab, $paymentId));

            return $this->deletePayment->handle($tab->id, $paymentId);
        });
    }

    /** @return list<int> the cash session of the payment being removed, if it has one */
    private function cashSessionOf(TabData $tab, int $paymentId): array
    {
        foreach ($tab->payments as $payment) {
            if ($payment->id === $paymentId && $payment->cash_session_id !== null) {
                return [$payment->cash_session_id];
            }
        }

        return [];
    }
}

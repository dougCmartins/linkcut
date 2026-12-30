<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Cashier\Actions\FindOpenCashSession;
use Domain\Orchestrator\Tab\Data\RecordTabPaymentData;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\FindTabBookingId;
use Domain\Sales\Actions\StoreTabPayment;
use Domain\Sales\Data\StoreTabPaymentData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Schedule\Models\BookingRequest;
use Illuminate\Support\Facades\DB;

/**
 * Records a payment received on an open tab. The sum may stay below or go over the total (D11). Cash joins the open
 * cash session of the unit, so what was received already shows in the cash register (ADR 0005, item 1).
 */
final class RecordTabPayment
{
    public function __construct(
        private readonly FindTabBookingId $findBookingId,
        private readonly FindTab $findTab,
        private readonly AssertCanManageTab $assertCanManage,
        private readonly StoreTabPayment $storePayment,
        private readonly FindOpenCashSession $findOpenCashSession,
    ) {}

    public function handle(TabIdData $id, RecordTabPaymentData $data): TabData
    {
        $bookingId = $this->findBookingId->handle($id);

        return DB::transaction(function () use ($id, $data, $bookingId): TabData {
            // Same lock order as "Concluir" (appointment, then tab), so the two cannot deadlock.
            if ($bookingId !== null) {
                BookingRequest::query()->lockForUpdate()->find($bookingId);
            }
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            $this->assertCanManage->handle($tab);

            return $this->storePayment->handle(new StoreTabPaymentData(
                tab_id: $tab->id,
                method: $data->method,
                amount_in_cents: $data->amount_in_cents,
                card_brand: $data->card_brand,
                card_kind: $data->card_kind,
                cash_session_id: $this->cashSessionFor($data->method, $tab->date),
            ));
        });
    }

    /**
     * The cash session the payment belongs to: only cash, only with a session open now, and a session that was
     * reopened takes new sales of its business date alone (R6). Read with a lock, after the tab, and only for cash:
     * one query more than the other methods (AC42). Without an open session the payment is recorded without one (D4).
     */
    private function cashSessionFor(PaymentMethod $method, string $tabDate): ?int
    {
        if ($method !== PaymentMethod::Cash) {
            return null;
        }

        $session = $this->findOpenCashSession->handle(lock: true);
        if ($session === null || ($session->reopened_at !== null && $session->business_date !== $tabDate)) {
            return null;
        }

        return $session->id;
    }
}

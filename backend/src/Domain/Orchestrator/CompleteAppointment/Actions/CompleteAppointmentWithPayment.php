<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CompleteAppointment\Actions;

use Domain\Orchestrator\CompleteAppointment\Data\CompleteWithPaymentData;
use Domain\Orchestrator\CompleteAppointment\Data\PaidCompletionData;
use Domain\Orchestrator\StaffAgenda\Actions\AssertCanActOnBooking;
use Domain\Orchestrator\Tab\Actions\OpenTabForBooking;
use Domain\Orchestrator\Tab\Actions\RecordTabPayment;
use Domain\Orchestrator\Tab\Data\RecordTabPaymentData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabStatus;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Exceptions\InvalidStatusTransitionException;
use Domain\Schedule\Models\BookingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * "Concluir com pagamento": the same completion of one touch, with what is still owed on the tab recorded as a
 * payment in the same transaction. Informing the payment is optional, so the `complete` route is untouched (ADR 0004,
 * D5). The cash register is none of this Action's business: RecordTabPayment is what links cash to the open session
 * (ADR 0005, item 1). Lock order: appointment, then tab, then cash register (ADR 0005, item 4).
 */
final class CompleteAppointmentWithPayment
{
    public function __construct(
        private readonly AssertCanActOnBooking $assertCanActOnBooking,
        private readonly OpenTabForBooking $openTab,
        private readonly RecordTabPayment $recordPayment,
        private readonly CompleteAppointment $completeAppointment,
    ) {}

    public function handle(BookingRequestIdData $id, CompleteWithPaymentData $payment): PaidCompletionData
    {
        return DB::transaction(function () use ($id, $payment): PaidCompletionData {
            // The row lock serializes two "Concluir" at once, and comes before the tab so the two cannot deadlock.
            BookingRequest::query()->lockForUpdate()->find($id->id) ?? throw new BookingRequestNotFoundException;
            $this->assertCanActOnBooking->handle($id);

            $tab = $this->openTab->handle($id);
            // An already concluded appointment has its tab closed: the refusal is the one of the `complete` route.
            if ($tab->status === TabStatus::Closed) {
                throw new InvalidStatusTransitionException;
            }

            // What is still owed: already paid, paid over or free leaves nothing to record (AC55).
            $remainder = $tab->total_in_cents - $tab->paid_in_cents;
            $paymentId = $remainder >= 1 ? $this->pay($tab->id, $remainder, $payment) : null;
            // Pending, of another day or concluded meanwhile: the 409 undoes the tab and the payment above.
            $completed = $this->completeAppointment->handle($id);

            Log::info('appointment_completed_with_payment', [
                'booking_request_id' => $id->id,
                'tab_id' => $tab->id,
                'payment_id' => $paymentId,
                'method' => $payment->method->value,
                'amount_in_cents' => $paymentId !== null ? $remainder : 0,
                'price_in_cents' => $completed->price_in_cents,
            ]);

            return new PaidCompletionData(
                request: $completed->request,
                price_in_cents: $completed->price_in_cents,
                cost_in_cents: $completed->cost_in_cents,
                tab_id: $tab->id,
                payment_id: $paymentId,
            );
        });
    }

    /** Records the payment on the tab and answers the id of the new one. */
    private function pay(int $tabId, int $amountInCents, CompleteWithPaymentData $payment): int
    {
        $paid = $this->recordPayment->handle(new TabIdData(id: $tabId), new RecordTabPaymentData(
            method: $payment->method,
            amount_in_cents: $amountInCents,
            card_kind: $payment->card_kind,
            card_brand: $payment->card_brand,
        ));

        // The payments come ordered by id (Sales\Actions\StoreTabPayment), so the new one is the last.
        return $paid->payments[array_key_last($paid->payments)]->id;
    }
}

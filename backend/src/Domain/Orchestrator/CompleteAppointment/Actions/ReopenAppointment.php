<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CompleteAppointment\Actions;

use Domain\Finance\Actions\AssertAppointmentNotInClosedPeriod;
use Domain\Finance\Actions\RemoveCommissionEntry;
use Domain\Finance\Actions\RemoveServiceRevenue;
use Domain\Finance\Data\BookingRequestIdData as RevenueRequestIdData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Actions\ReopenTab;
use Domain\Sales\Actions\FindTabForBooking;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabStatus;
use Domain\Schedule\Actions\ReopenBookingRequest;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Undo of "Concluir": owner only; blocked while the commission period is closed (P5). */
final class ReopenAppointment
{
    public function __construct(
        private readonly FindTabForBooking $findTab,
        private readonly ReopenTab $reopenTab,
        private readonly ReopenBookingRequest $reopen,
        private readonly RemoveServiceRevenue $removeRevenue,
        private readonly RemoveCommissionEntry $removeCommission,
        private readonly AssertAppointmentNotInClosedPeriod $assertNotClosed,
    ) {}

    public function handle(BookingRequestIdData $id): BookingRequestData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        return DB::transaction(function () use ($id): BookingRequestData {
            // Same lock order as "Concluir" (appointment, then tab), so the two cannot deadlock.
            $booking = BookingRequest::query()->lockForUpdate()->find($id->id) ?? throw new BookingRequestNotFoundException;

            $tab = $this->findTab->handle($booking->id);
            if ($tab !== null && $tab->status === TabStatus::Closed) {
                return $this->reopenTab->handle(new TabIdData(id: $tab->id));
            }

            // Concluded before the tab existed: the ledger rows are found by the appointment.
            $this->assertNotClosed->handle($booking->id, (string) $booking->date);

            $request = $this->reopen->handle($id);
            $this->removeRevenue->handle(new RevenueRequestIdData(booking_request_id: $request->id));
            $this->removeCommission->handle(new RevenueRequestIdData(booking_request_id: $request->id));

            return $request;
        });
    }
}

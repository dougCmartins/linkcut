<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CancelAppointment\Actions;

use Domain\Orchestrator\StaffAgenda\Actions\AssertCanActOnBooking;
use Domain\Schedule\Actions\CancelBookingRequest;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Models\BookingRequest;

/**
 * "Cancelar" in the agenda grid: the owner cancels any appointment of the unit, a barber only their own
 * (the "see unit agenda" key is read-only). Waiting or confirmed only, with no deadline and no date filter;
 * the time is free again and nobody is notified.
 */
final class CancelAppointmentByStaff
{
    public function __construct(
        private readonly AssertCanActOnBooking $assertCanAct,
        private readonly CancelBookingRequest $cancel,
    ) {}

    public function handle(BookingRequestIdData $id): BookingRequestData
    {
        $this->assertCanAct->handle($id);
        $booking = BookingRequest::query()->find($id->id) ?? throw new BookingRequestNotFoundException;

        return $this->cancel->handle($id, $booking->status);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Orchestrator\AppointmentSeries\Data\CancelSeriesData;
use Domain\Orchestrator\AppointmentSeries\Data\CancelSeriesResultData;
use Domain\Orchestrator\CreateAppointment\Support\PanelBooking;
use Domain\Schedule\Actions\CancelBookingRequest;
use Domain\Schedule\Actions\ListSeriesBookings;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Data\SeriesIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Context\TenantClock;
use Domain\Tenant\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The owner (any series of the unit) or the series' barber cancels the pending and confirmed occurrences of a series
 * in a range of days (from today on by default); the barber only those still on their own agenda. Completed and already cancelled ones are left as they are.
 * Each one goes through the single-booking cancel (at most 12), all or none. No e-mail is sent (0007 D2).
 */
final class CancelAppointmentSeries
{
    public function __construct(
        private readonly ListSeriesBookings $listSeriesBookings,
        private readonly PanelBooking $panelBooking,
        private readonly CancelBookingRequest $cancelBookingRequest,
        private readonly TenantClock $clock,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(CancelSeriesData $data): CancelSeriesResultData
    {
        $from = $data->from_date ?? $this->clock->today()->format('Y-m-d');
        $to = $data->to_date;

        // Read and cancel under one transaction and the unit lock: a concurrent repeat waits, then sees them cancelled.
        [$series, $bookings, $toCancel] = DB::transaction(function () use ($data, $from, $to): array {
            Tenant::query()->whereKey($this->currentTenant->id())->lockForUpdate()->firstOrFail(['id']);
            $series = $this->listSeriesBookings->handle(new SeriesIdData(id: $data->id));
            $author = $this->panelBooking->authorFor($series->staff_id);
            $isOwner = $author->role === UserRole::Owner;

            /** @var list<BookingRequestData> $bookings */
            $bookings = $series->bookings->all();
            // A barber only cancels what is on their own agenda (0004): an occurrence reassigned to a colleague is kept.
            $toCancel = array_values(array_filter(
                $bookings,
                fn (BookingRequestData $booking): bool => $booking->status->isCancellableByClient()
                    && ($isOwner || $booking->staff_id === $series->staff_id)
                    && $booking->date >= $from
                    && ($to === null || $booking->date <= $to),
            ));
            foreach ($toCancel as $booking) {
                $this->cancelBookingRequest->handle(new BookingRequestIdData(id: $booking->id), $booking->status);
            }

            return [$series, $bookings, $toCancel];
        });

        $cancelledIds = array_map(fn (BookingRequestData $booking): int => $booking->id, $toCancel);
        $kept = count(array_filter(
            $bookings,
            fn (BookingRequestData $booking): bool => ! in_array($booking->id, $cancelledIds, true)
                && in_array($booking->status, BookingStatus::blocking(), true),
        ));
        Log::info('schedule_series_cancelled', [
            'series_id' => $series->series_id,
            'from' => $from,
            'to' => $to,
            'cancelled' => count($toCancel),
            'kept' => $kept,
        ]);

        return new CancelSeriesResultData(cancelled: count($toCancel), kept: $kept);
    }
}

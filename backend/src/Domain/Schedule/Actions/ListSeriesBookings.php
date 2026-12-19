<?php

declare(strict_types=1);

namespace Domain\Schedule\Actions;

use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\SeriesBookingsData;
use Domain\Schedule\Data\SeriesIdData;
use Domain\Schedule\Exceptions\SeriesNotFoundException;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Models\BookingSeries;
use Spatie\LaravelData\DataCollection;

/** The occurrences of a series of the current unit (at most 12); a series of another unit is "not found". */
final class ListSeriesBookings
{
    public function handle(SeriesIdData $id): SeriesBookingsData
    {
        $series = BookingSeries::query()->find($id->id, ['id', 'staff_id']) ?? throw new SeriesNotFoundException;
        $bookings = BookingRequest::query()
            ->where('series_id', $series->id)
            ->orderBy('date')
            ->orderBy('starts_at')
            ->get();

        return new SeriesBookingsData(
            series_id: (int) $series->id,
            staff_id: (int) $series->staff_id,
            bookings: BookingRequestData::collect($bookings, DataCollection::class),
        );
    }
}

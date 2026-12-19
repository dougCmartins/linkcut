<?php

declare(strict_types=1);

namespace Domain\Schedule\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** A booking series with every occurrence of it, in any status, by date. */
final class SeriesBookingsData extends Data
{
    /** @param  DataCollection<int, BookingRequestData>  $bookings */
    public function __construct(
        public readonly int $series_id,
        /** The barber the series was made for (an occurrence may have been reassigned since). */
        public readonly int $staff_id,
        #[DataCollectionOf(BookingRequestData::class)]
        public readonly DataCollection $bookings,
    ) {}
}

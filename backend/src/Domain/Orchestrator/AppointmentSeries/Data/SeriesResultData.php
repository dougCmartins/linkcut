<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Data;

use Domain\Schedule\Data\BookingRequestData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** The series made: the bookings created and the occurrences skipped. */
final class SeriesResultData extends Data
{
    /**
     * @param  DataCollection<int, BookingRequestData>  $created
     * @param  DataCollection<int, SkippedOccurrenceData>  $skipped
     */
    public function __construct(
        public readonly int $series_id,
        #[DataCollectionOf(BookingRequestData::class)]
        public readonly DataCollection $created,
        #[DataCollectionOf(SkippedOccurrenceData::class)]
        public readonly DataCollection $skipped,
    ) {}
}

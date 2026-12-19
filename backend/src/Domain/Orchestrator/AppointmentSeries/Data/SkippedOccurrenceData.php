<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Data;

use Spatie\LaravelData\Data;

/** An occurrence of the series that was not booked, and why (D4 = B). */
final class SkippedOccurrenceData extends Data
{
    public const SLOT_UNAVAILABLE = 'SLOT_UNAVAILABLE';

    public const STAFF_NOT_BOOKABLE = 'STAFF_NOT_BOOKABLE';

    public function __construct(
        public readonly string $date,
        /** SLOT_UNAVAILABLE (clash, block, closed day, vacation) or STAFF_NOT_BOOKABLE (the loan ended before the day). */
        public readonly string $code,
    ) {}
}

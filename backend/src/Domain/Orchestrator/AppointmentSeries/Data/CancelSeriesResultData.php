<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Data;

use Spatie\LaravelData\Data;

/** What a series cancel did. */
final class CancelSeriesResultData extends Data
{
    public function __construct(
        /** Occurrences cancelled by this call (0 when repeated). */
        public readonly int $cancelled,
        /** Occurrences of the series that still hold their time (pending, confirmed or completed). */
        public readonly int $kept,
    ) {}
}

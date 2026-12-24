<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Domain\Sales\Data\TabData;
use Domain\Schedule\Data\BookingRequestData;
use Spatie\LaravelData\Data;

/** A closed tab, what went into the revenue and the appointment behind it. */
final class ClosedTabData extends Data
{
    public function __construct(
        public readonly TabData $tab,
        public readonly int $revenue_in_cents,
        public readonly int $cost_in_cents,
        public readonly ?BookingRequestData $request,
        /** The tab was closed before this call: nothing was written. */
        public readonly bool $already_closed,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Data;

use Spatie\LaravelData\Data;

/** Free start times of one barber on one day for the panel (no booking window, no cut of "now"). */
final class PanelFreeTimesData extends Data
{
    /** @param list<string> $times "HH:mm" */
    public function __construct(
        public readonly int $staff_id,
        public readonly string $date,
        public readonly bool $is_open,
        public readonly array $times,
    ) {}
}

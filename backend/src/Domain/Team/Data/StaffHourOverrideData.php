<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

/** Hours of a barber for a period of dates; the times are null when the period is closed. */
final class StaffHourOverrideData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $staff_id,
        public readonly string $starts_on,
        public readonly string $ends_on,
        public readonly bool $is_open,
        public readonly ?string $opens_at,
        public readonly ?string $closes_at,
        public readonly ?string $break_starts_at,
        public readonly ?string $break_ends_at,
        public readonly ?string $note,
    ) {}
}

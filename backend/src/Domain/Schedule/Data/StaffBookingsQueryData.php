<?php

declare(strict_types=1);

namespace Domain\Schedule\Data;

use Spatie\LaravelData\Data;

/** The bookings of one barber of the current unit; `until` (inclusive, Y-m-d) caps the date when given. */
final class StaffBookingsQueryData extends Data
{
    public function __construct(public readonly int $staff_id, public readonly ?string $until = null) {}
}

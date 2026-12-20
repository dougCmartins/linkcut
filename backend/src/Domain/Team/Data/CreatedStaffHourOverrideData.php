<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

/** A just-created hours override, with how many blocking bookings of the period fall outside its hours. */
final class CreatedStaffHourOverrideData extends Data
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
        public readonly int $conflicting_bookings,
    ) {}

    public static function fromOverride(StaffHourOverrideData $override, int $conflictingBookings): self
    {
        return new self(
            id: $override->id,
            staff_id: $override->staff_id,
            starts_on: $override->starts_on,
            ends_on: $override->ends_on,
            is_open: $override->is_open,
            opens_at: $override->opens_at,
            closes_at: $override->closes_at,
            break_starts_at: $override->break_starts_at,
            break_ends_at: $override->break_ends_at,
            note: $override->note,
            conflicting_bookings: $conflictingBookings,
        );
    }
}

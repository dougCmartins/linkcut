<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Spatie\LaravelData\Data;

/** A just-created block, with how many blocking bookings it overlaps (null for weekly blocks). */
final class CreatedStaffTimeBlockData extends Data
{
    /**
     * @param  list<int>|null  $weekdays
     */
    public function __construct(
        public readonly int $id,
        public readonly int $staff_id,
        public readonly string $starts_at,
        public readonly string $ends_at,
        public readonly ?StaffTimeBlockRecurrence $recurrence,
        public readonly ?array $weekdays,
        public readonly ?string $note,
        public readonly ?int $conflicting_bookings,
    ) {}

    public static function fromBlock(StaffTimeBlockData $block, ?int $conflictingBookings): self
    {
        return new self(
            id: $block->id,
            staff_id: $block->staff_id,
            starts_at: $block->starts_at,
            ends_at: $block->ends_at,
            recurrence: $block->recurrence,
            weekdays: $block->weekdays,
            note: $block->note,
            conflicting_bookings: $conflictingBookings,
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\PublicBooking\Support;

/** What `StaffSlotCheck` found for one barber on one day. */
final class StaffDaySlots
{
    /**
     * @param  list<string>  $times  free start times "HH:mm"
     * @param  list<array{0: string, 1: string}>  $occupied  taken bookings, blocks and break as "HH:mm" ranges
     */
    public function __construct(
        public readonly array $times,
        /** The barber works that weekday (false also when the service is not offered on it). */
        public readonly bool $is_open,
        public readonly ?string $opens_at,
        /** Bookings that take the barber time that day (what ListBusySlots returns). */
        public readonly int $bookings_of_day,
        public readonly array $occupied,
    ) {}

    public static function closed(): self
    {
        return new self(times: [], is_open: false, opens_at: null, bookings_of_day: 0, occupied: []);
    }
}

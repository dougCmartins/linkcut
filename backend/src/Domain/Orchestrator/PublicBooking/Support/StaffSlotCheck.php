<?php

declare(strict_types=1);

namespace Domain\Orchestrator\PublicBooking\Support;

use Carbon\CarbonImmutable;
use Domain\Schedule\Actions\ListBusySlots;
use Domain\Schedule\Data\BusySlotData;
use Domain\Schedule\Data\DateRangeData;
use Domain\Settings\Data\BookingOptionsData;
use Domain\Settings\Data\BusinessHourData;
use Domain\Settings\Data\PublicServiceData;
use Domain\Team\Actions\ListStaffBlockRangesForDate;
use Domain\Team\Actions\ListStaffBusinessHours;
use Domain\Team\Actions\ListStaffHourOverridesInRange;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Support\HoursForDate;

/**
 * The one rule of "this time is free for this barber": the barber's hours of the day (an hours override of the
 * date wins over the weekly row), break, time blocks,
 * taken bookings, vacation and the weekdays the service is offered on. Shared by the public page and the panel.
 * The caller owns what differs: the public booking window and the cut of "now" (`$nowMinutes`, null = no cut).
 */
final class StaffSlotCheck
{
    public function __construct(
        private readonly ListBusySlots $listBusySlots,
        private readonly ListStaffBusinessHours $listHours,
        private readonly ListStaffBlockRangesForDate $listBlocks,
        private readonly ListStaffHourOverridesInRange $listOverrides,
    ) {}

    public function forDay(
        int $staffId,
        string $date,
        PublicServiceData $service,
        BookingOptionsData $options,
        ?int $nowMinutes,
        ?CarbonImmutable $day = null,
    ): StaffDaySlots {
        $day ??= CarbonImmutable::createFromFormat('!Y-m-d', $date);
        if (! AvailableTimes::allowsWeekday($service, $day->dayOfWeek)) {
            return StaffDaySlots::closed();
        }

        $staff = new StaffIdData(id: $staffId);
        $match = HoursForDate::resolve(
            $this->listHours->handle($staff)->all(),
            $this->listOverrides->handle($staff, $date, $date)->all(),
            $date,
        );
        $hours = $match === null ? null : new BusinessHourData(
            weekday: $match->weekday,
            is_open: $match->is_open,
            opens_at: $match->opens_at,
            closes_at: $match->closes_at,
        );

        $busy = collect($this->listBusySlots->handle(new DateRangeData(from: $date, to: $date), $staffId)->all())
            ->map(fn (BusySlotData $slot): array => [$slot->starts_at, $slot->ends_at])
            ->values()
            ->all();
        $blocks = [...$this->listBlocks->handle(new StaffIdData(id: $staffId), $date), ...($match?->breakRanges() ?? [])];
        $times = StaffAvailability::forDay(
            date: $date,
            hours: $hours,
            vacation: $options->vacation,
            intervalMinutes: $options->slot_interval_minutes,
            durationMinutes: $service->duration_minutes,
            busy: array_merge($busy, $blocks),
            nowMinutes: $nowMinutes,
        );

        return new StaffDaySlots(
            times: $times,
            is_open: $hours !== null && $hours->is_open,
            opens_at: $hours?->opens_at,
            bookings_of_day: count($busy),
            occupied: array_merge($busy, $blocks),
        );
    }
}

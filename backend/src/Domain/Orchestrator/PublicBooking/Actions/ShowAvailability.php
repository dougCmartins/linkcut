<?php

declare(strict_types=1);

namespace Domain\Orchestrator\PublicBooking\Actions;

use Domain\Orchestrator\PublicBooking\Data\AvailabilityData;
use Domain\Orchestrator\PublicBooking\Data\AvailabilityQueryData;
use Domain\Orchestrator\PublicBooking\Data\AvailableDayData;
use Domain\Orchestrator\PublicBooking\Support\AvailableTimes;
use Domain\Orchestrator\PublicBooking\Support\StaffAvailability;
use Domain\Schedule\Actions\ListBusySlots;
use Domain\Schedule\Data\BusySlotData;
use Domain\Schedule\Data\DateRangeData;
use Domain\Settings\Actions\ShowBookingOptions;
use Domain\Settings\Data\BusinessHourData;
use Domain\Team\Actions\ListActiveStaffForServices;
use Domain\Team\Actions\ListLoanEndDates;
use Domain\Team\Actions\ListLoanReturnDates;
use Domain\Team\Actions\ListStaffBlockRangesForDate;
use Domain\Team\Actions\ListStaffBusinessHours;
use Domain\Team\Actions\ListStaffHourOverridesInRange;
use Domain\Team\Data\StaffBusinessHourData;
use Domain\Team\Data\StaffHourOverrideData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Support\HoursForDate;
use Domain\Team\Support\StaffServiceCoverage;
use Domain\Tenant\Context\TenantClock;
use Spatie\LaravelData\DataCollection;

/** Free times of the booking window: staff hours + blocks + taken times per barber (or any free barber). */
final class ShowAvailability
{
    public function __construct(
        private readonly ShowBookingOptions $showBookingOptions,
        private readonly ListBusySlots $listBusySlots,
        private readonly ListActiveStaffForServices $listActiveStaff,
        private readonly ListLoanEndDates $listLoanEndDates,
        private readonly ListLoanReturnDates $listLoanReturnDates,
        private readonly ListStaffBusinessHours $listHours,
        private readonly ListStaffBlockRangesForDate $listBlocks,
        private readonly ListStaffHourOverridesInRange $listOverrides,
        private readonly TenantClock $clock,
    ) {}

    public function handle(AvailabilityQueryData $data): AvailabilityData
    {
        $options = $this->showBookingOptions->handle();
        $serviceIds = array_map('intval', $data->service_ids ?? []);
        $service = AvailableTimes::services($options, $serviceIds);

        $staffIds = $data->staff_id !== null
            ? StaffServiceCoverage::filter([$data->staff_id], $serviceIds !== [] ? $serviceIds : [$service->id])
            : $this->listActiveStaff->handle($serviceIds !== [] ? $serviceIds : [$service->id]);

        $now = $this->clock->now();
        $today = $now->startOfDay();
        $last = $today->addDays($options->booking_window_days - 1);
        // A borrowed barber is offered only until the last day of the loan (docs/decisoes/0003), one query for all.
        $lastDays = $this->listLoanEndDates->handle($staffIds);
        // A barber lent out of this unit is offered again only after the last day of the loan (docs/decisoes/0009).
        $returnDays = $this->listLoanReturnDates->handle($staffIds);
        // Hours overrides of the window: one read per barber that reaches the day loop, whatever the number of overrides.
        /** @var array<int, list<StaffHourOverrideData>> $overrides */
        $overrides = [];

        $days = [];
        for ($day = $today; $day <= $last; $day = $day->addDay()) {
            $date = $day->toDateString();
            if (! AvailableTimes::allowsWeekday($service, $day->dayOfWeek)) {
                $days[] = new AvailableDayData(date: $date, times: []);

                continue;
            }
            $times = [];
            foreach ($staffIds as $staffId) {
                if (isset($lastDays[$staffId]) && $date > $lastDays[$staffId]) {
                    continue;
                }
                if (isset($returnDays[$staffId]) && $date <= $returnDays[$staffId]) {
                    continue;
                }
                $overrides[$staffId] ??= $this->listOverrides->handle(new StaffIdData(id: $staffId), $today->toDateString(), $last->toDateString())->all();
                $staffHours = $this->staffHoursForDay($staffId, $date, $overrides[$staffId]);
                $hours = $staffHours === null ? null : new BusinessHourData(
                    weekday: $staffHours->weekday,
                    is_open: $staffHours->is_open,
                    opens_at: $staffHours->opens_at,
                    closes_at: $staffHours->closes_at,
                );
                $busy = collect($this->listBusySlots->handle(new DateRangeData(from: $date, to: $date), $staffId)->all())
                    ->map(fn (BusySlotData $slot): array => [$slot->starts_at, $slot->ends_at])
                    ->values()
                    ->all();
                $blocks = $this->listBlocks->handle(new StaffIdData(id: $staffId), $date);
                $staffTimes = StaffAvailability::forDay(
                    date: $date,
                    hours: $hours,
                    vacation: $options->vacation,
                    intervalMinutes: $options->slot_interval_minutes,
                    durationMinutes: $service->duration_minutes,
                    busy: array_merge($busy, $blocks, $staffHours?->breakRanges() ?? []),
                    nowMinutes: $day->isSameDay($now) ? $now->hour * 60 + $now->minute : null,
                );
                $times = array_values(array_unique([...$times, ...$staffTimes]));
            }
            sort($times);
            $days[] = new AvailableDayData(date: $date, times: $times);
        }

        return new AvailabilityData(service_id: $service->id, days: new DataCollection(AvailableDayData::class, $days));
    }

    /** @param list<StaffHourOverrideData> $overrides */
    private function staffHoursForDay(int $staffId, string $date, array $overrides): ?StaffBusinessHourData
    {
        return HoursForDate::resolve($this->listHours->handle(new StaffIdData(id: $staffId))->all(), $overrides, $date);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\AgendaGrid\Data\AgendaAppointmentData;
use Domain\Orchestrator\AgendaGrid\Data\AgendaBlockData;
use Domain\Orchestrator\AgendaGrid\Data\AgendaColumnData;
use Domain\Orchestrator\AgendaGrid\Data\AgendaGridData;
use Domain\Orchestrator\AgendaGrid\Data\AgendaGridQueryData;
use Domain\Orchestrator\StaffAgenda\Actions\ResolveAgendaScope;
use Domain\Schedule\Actions\ListBookingRequestsForDate;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Team\Actions\ListAgendaStaff;
use Domain\Team\Actions\ListStaffDaySchedules;
use Domain\Team\Data\AgendaStaffData;
use Domain\Team\Data\StaffDayBlockData;
use Domain\Team\Data\StaffDayScheduleData;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/**
 * The agenda grid of one day (docs/planos/agenda-em-grade T3): one column per barber who works that day, plus one
 * closed column for whoever does not work that day but has a booking on it (R2). Owner path only: a barber gets no
 * columns until T3b brings their visibility rules (fails closed, nothing is read).
 */
final class ShowAgendaGrid
{
    public function __construct(
        private readonly TenantClock $clock,
        private readonly ResolveAgendaScope $resolveScope,
        private readonly ListBookingRequestsForDate $listBookings,
        private readonly ListAgendaStaff $listStaff,
        private readonly ListStaffDaySchedules $listSchedules,
    ) {}

    public function handle(AgendaGridQueryData $data): AgendaGridData
    {
        $date = $data->date ?? $this->clock->today()->format('Y-m-d');

        /** @var User|null $user */
        $user = Auth::user();
        if ($user?->role !== UserRole::Owner) {
            return new AgendaGridData($date, AgendaColumnData::collect([], DataCollection::class));
        }

        $bookings = $this->listBookings->handle($date, $this->resolveScope->handle());
        $bookedStaffIds = array_values(array_unique($bookings->toCollection()->pluck('staff_id')->all()));
        $staff = $this->listStaff->handle($date, $bookedStaffIds);
        $workingIds = array_map(
            fn (AgendaStaffData $member): int => $member->id,
            array_values(array_filter($staff, fn (AgendaStaffData $member): bool => $member->works_on_day)),
        );
        $schedules = $this->listSchedules->handle($workingIds, $date)->toCollection()->keyBy('staff_id');
        $bookingsByStaff = $bookings->toCollection()->groupBy('staff_id');

        $columns = array_map(fn (AgendaStaffData $member): AgendaColumnData => $this->column(
            $member,
            $member->works_on_day ? $schedules->get($member->id) : null,
            $bookingsByStaff->get($member->id, collect())->all(),
        ), $staff);

        return new AgendaGridData($date, AgendaColumnData::collect($columns, DataCollection::class));
    }

    /** @param list<BookingRequestData> $bookings */
    private function column(AgendaStaffData $member, ?StaffDayScheduleData $schedule, array $bookings): AgendaColumnData
    {
        $hours = $schedule?->hours;
        $isOpen = $hours !== null && $hours->is_open;
        $blocks = $schedule !== null ? $schedule->blocks->all() : [];

        return new AgendaColumnData(
            staff_id: $member->id,
            staff_name: $member->name,
            is_open: $isOpen,
            opens_at: $isOpen ? $hours->opens_at : null,
            closes_at: $isOpen ? $hours->closes_at : null,
            break_starts_at: $isOpen ? $hours->break_starts_at : null,
            break_ends_at: $isOpen ? $hours->break_ends_at : null,
            can_block: $member->works_on_day,
            appointments: AgendaAppointmentData::collect(
                array_map(fn (BookingRequestData $booking): AgendaAppointmentData => $this->appointment($booking), $bookings),
                DataCollection::class,
            ),
            blocks: AgendaBlockData::collect(
                array_map(fn (StaffDayBlockData $block): AgendaBlockData => new AgendaBlockData(
                    id: $block->id,
                    starts_at: $block->starts_at,
                    ends_at: $block->ends_at,
                    note: $block->note,
                    recurring: $block->recurring,
                    multi_day: $block->multi_day,
                ), $blocks),
                DataCollection::class,
            ),
        );
    }

    /** The owner path: every contact is visible and every pending or confirmed booking can be cancelled. */
    private function appointment(BookingRequestData $booking): AgendaAppointmentData
    {
        return new AgendaAppointmentData(
            id: $booking->id,
            staff_id: $booking->staff_id,
            client_name: $booking->client_name,
            client_whatsapp: $booking->client_whatsapp,
            service_name: $booking->service_name,
            starts_at: $booking->starts_at,
            ends_at: $booking->ends_at,
            status: $booking->status,
            can_cancel: $booking->status->isCancellableByClient(),
            is_fit_in: $booking->is_fit_in,
            series_id: $booking->series_id,
        );
    }
}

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
use Domain\Schedule\Data\AgendaScopeData;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Team\Actions\FindStaffByUserInCurrentUnit;
use Domain\Team\Actions\ListAgendaStaff;
use Domain\Team\Actions\ListStaffDaySchedules;
use Domain\Team\Data\AgendaStaffData;
use Domain\Team\Data\StaffDayBlockData;
use Domain\Team\Data\StaffDayScheduleData;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/**
 * The agenda grid of one day (docs/planos/agenda-em-grade T3, T3b): one column per barber who works that day, plus one
 * closed column for whoever does not work that day but has a booking on it (R2). ResolveAgendaScope decides who is
 * seen: the owner and a barber with see_unit_agenda get the unit, any other barber only their own column, and a barber
 * with no staff record in the unit gets no columns and no booking is read. A barber only gets the client's contact,
 * the block note, `can_cancel`, `can_answer` and `can_block` (this one also needs manage_own_blocks) on what is theirs.
 */
final class ShowAgendaGrid
{
    public function __construct(
        private readonly TenantClock $clock,
        private readonly ResolveAgendaScope $resolveScope,
        private readonly FindStaffByUserInCurrentUnit $findOwnStaff,
        private readonly ListBookingRequestsForDate $listBookings,
        private readonly ListAgendaStaff $listStaff,
        private readonly ListStaffDaySchedules $listSchedules,
    ) {}

    public function handle(AgendaGridQueryData $data): AgendaGridData
    {
        $date = $data->date ?? $this->clock->today()->format('Y-m-d');

        /** @var User|null $user */
        $user = Auth::user();
        $isOwner = $user?->role === UserRole::Owner;
        $scope = $this->resolveScope->handle();
        $seesNothing = ! $scope->whole_unit && $scope->staff_id === null;
        $own = $user === null || $isOwner || $seesNothing ? null : $this->findOwnStaff->handle($user->id);
        if (! $isOwner && $own === null) {
            return new AgendaGridData($date, AgendaColumnData::collect([], DataCollection::class));
        }

        $bookings = $this->listBookings->handle($date, $scope);
        $staff = $this->visibleStaff($date, $scope, $bookings);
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
            isTheirs: $isOwner || $member->id === $own?->id,
            mayBlockTheirs: $isOwner || $own?->permissions->manage_own_blocks === true,
        ), $staff);

        return new AgendaGridData($date, AgendaColumnData::collect($columns, DataCollection::class));
    }

    /**
     * Whole unit: who works that day or has a booking on it. One barber: only their own row, even with no booking.
     *
     * @param  DataCollection<int, BookingRequestData>  $bookings
     * @return list<AgendaStaffData>
     */
    private function visibleStaff(string $date, AgendaScopeData $scope, DataCollection $bookings): array
    {
        if ($scope->whole_unit) {
            return $this->listStaff->handle($date, array_values(array_unique($bookings->toCollection()->pluck('staff_id')->all())));
        }

        return array_values(array_filter(
            $this->listStaff->handle($date, [(int) $scope->staff_id]),
            fn (AgendaStaffData $member): bool => $member->id === $scope->staff_id,
        ));
    }

    /**
     * @param  list<BookingRequestData>  $bookings
     * @param  bool  $isTheirs  the user may act on this column: any for the owner, only their own for a barber
     */
    private function column(
        AgendaStaffData $member,
        ?StaffDayScheduleData $schedule,
        array $bookings,
        bool $isTheirs,
        bool $mayBlockTheirs,
    ): AgendaColumnData {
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
            can_block: $member->works_on_day && $isTheirs && $mayBlockTheirs,
            appointments: AgendaAppointmentData::collect(
                array_map(fn (BookingRequestData $booking): AgendaAppointmentData => $this->appointment($booking, $isTheirs), $bookings),
                DataCollection::class,
            ),
            blocks: AgendaBlockData::collect(
                array_map(fn (StaffDayBlockData $block): AgendaBlockData => new AgendaBlockData(
                    id: $block->id,
                    starts_at: $block->starts_at,
                    ends_at: $block->ends_at,
                    note: $isTheirs ? $block->note : null,
                    recurring: $block->recurring,
                    multi_day: $block->multi_day,
                ), $blocks),
                DataCollection::class,
            ),
        );
    }

    /** The contact and the action flags only come on what the user may act on; a colleague's booking has none. */
    private function appointment(BookingRequestData $booking, bool $isTheirs): AgendaAppointmentData
    {
        return new AgendaAppointmentData(
            id: $booking->id,
            staff_id: $booking->staff_id,
            client_name: $booking->client_name,
            client_whatsapp: $isTheirs ? $booking->client_whatsapp : null,
            service_name: $booking->service_name,
            starts_at: $booking->starts_at,
            ends_at: $booking->ends_at,
            status: $booking->status,
            can_cancel: $isTheirs && $booking->status->isCancellableByClient(),
            can_answer: $isTheirs && $booking->status === BookingStatus::Pending,
            is_fit_in: $booking->is_fit_in,
            series_id: $booking->series_id,
        );
    }
}

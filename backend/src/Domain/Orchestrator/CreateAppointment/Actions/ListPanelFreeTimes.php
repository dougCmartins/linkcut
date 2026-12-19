<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\CreateAppointment\Data\PanelFreeTimesData;
use Domain\Orchestrator\CreateAppointment\Data\PanelFreeTimesQueryData;
use Domain\Orchestrator\PublicBooking\Support\AvailableTimes;
use Domain\Orchestrator\PublicBooking\Support\StaffSlotCheck;
use Domain\Schedule\Exceptions\BookingForbiddenException;
use Domain\Settings\Actions\ShowBookingOptions;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Actions\FindStaffByUser;
use Domain\Team\Data\StaffData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\StaffServiceUnavailableException;
use Domain\Team\Support\StaffServiceCoverage;
use Illuminate\Support\Facades\Auth;

/**
 * Free times of one barber on a day, by the same rule as the public page but without the booking window
 * and without the cut of "now" (a started time of today is still listed). The owner reads any barber of the
 * unit; a barber reads only their own agenda (0004). One barber per call, so the query count does not grow with the team.
 * It refuses what the creation refuses: a borrowed barber whose loan ended before the day, or one who does not do every service.
 */
final class ListPanelFreeTimes
{
    public function __construct(
        private readonly ShowBookingOptions $showBookingOptions,
        private readonly FindStaffById $findStaff,
        private readonly FindStaffByUser $findStaffByUser,
        private readonly StaffSlotCheck $slotCheck,
    ) {}

    public function handle(PanelFreeTimesQueryData $data): PanelFreeTimesData
    {
        // Tenant-scoped lookup first: a barber of another unit, or on loan no more that day, is "not found" (404), before any permission answer.
        $staff = $this->findStaff->handle(new StaffIdData(id: $data->staff_id), bookableOn: $data->date);
        $this->assertCanRead($staff);

        $options = $this->showBookingOptions->handle();
        $serviceIds = array_map('intval', $data->service_ids);
        $service = AvailableTimes::services($options, $serviceIds);
        if (StaffServiceCoverage::filter([$staff->id], $serviceIds) === []) {
            throw new StaffServiceUnavailableException;
        }
        $slots = $this->slotCheck->forDay($staff->id, $data->date, $service, $options, nowMinutes: null);

        return new PanelFreeTimesData(
            staff_id: $staff->id,
            date: $data->date,
            is_open: $slots->is_open,
            times: $slots->times,
        );
    }

    private function assertCanRead(StaffData $staff): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            throw new BookingForbiddenException;
        }
        if ($user->role === UserRole::Owner) {
            return;
        }
        $own = $this->findStaffByUser->handle($user->id);
        if ($own === null || $own->id !== $staff->id || $own->tenant_id !== $staff->tenant_id) {
            throw new BookingForbiddenException;
        }
    }
}

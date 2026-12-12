<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffInvite\Actions;

use Domain\Identity\Actions\RevokeUserSessions;
use Domain\Identity\Data\UserIdData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffMove\Exceptions\StaffHasUpcomingAppointmentsException;
use Domain\Orchestrator\StaffPhoto\Support\StaffPhotoUrls;
use Domain\Schedule\Actions\ListUpcomingStaffBookings;
use Domain\Schedule\Data\StaffBookingsQueryData;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Actions\UpdateStaffActive;
use Domain\Team\Data\StaffData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Data\UpdateStaffActiveData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class UpdateTeamStaffActive
{
    public function __construct(
        private readonly FindStaffById $findStaffById,
        private readonly UpdateStaffActive $updateStaffActive,
        private readonly RevokeUserSessions $revokeUserSessions,
        private readonly ListUpcomingStaffBookings $listUpcoming,
        private readonly StaffPhotoUrls $photoUrls,
    ) {}

    public function handle(StaffIdData $id, UpdateStaffActiveData $data): StaffData
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        // D5: a removed barber loses the sessions they already have; sign-in and refresh are refused by the access gate.
        // Only the active -> inactive transition revokes, so saving "inactive" again on an old record leaves other units alone.
        $staff = DB::transaction(function () use ($id, $data, $user): StaffData {
            $current = $this->findStaffById->handle($id);
            $wasActive = $current->active;
            // Removing is refused, with nothing changed, while the barber has bookings to attend (the owner passes them first). Removing oneself stays a 422 in UpdateStaffActive.
            if ($wasActive && ! $data->active && $current->user_id !== $user->id) {
                $upcoming = $this->listUpcoming->handle(new StaffBookingsQueryData(staff_id: $id->id));
                if ($upcoming !== []) {
                    throw new StaffHasUpcomingAppointmentsException($upcoming);
                }
            }
            $staff = $this->updateStaffActive->handle($id, $data, $user->id);
            if ($wasActive && ! $staff->active && $staff->user_id !== null) {
                $this->revokeUserSessions->handle(new UserIdData(user_id: $staff->user_id));
            }

            return $staff;
        });

        return $this->photoUrls->forStaff($staff);
    }
}

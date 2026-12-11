<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffInvite\Actions;

use Domain\Identity\Actions\RevokeUserSessions;
use Domain\Identity\Data\UserIdData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffPhoto\Support\StaffPhotoUrls;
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
            $wasActive = $this->findStaffById->handle($id)->active;
            $staff = $this->updateStaffActive->handle($id, $data, $user->id);
            if ($wasActive && ! $staff->active && $staff->user_id !== null) {
                $this->revokeUserSessions->handle(new UserIdData(user_id: $staff->user_id));
            }

            return $staff;
        });

        return $this->photoUrls->forStaff($staff);
    }
}

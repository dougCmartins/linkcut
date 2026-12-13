<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffInvite\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Identity\Support\ContactMask;
use Domain\Orchestrator\StaffPhoto\Support\StaffPhotoUrls;
use Domain\Team\Actions\UpdateStaffProfile;
use Domain\Team\Data\StaffData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Data\UpdateStaffProfileData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

final class UpdateTeamStaffProfile
{
    public function __construct(
        private readonly UpdateStaffProfile $updateStaffProfile,
        private readonly StaffPhotoUrls $photoUrls,
    ) {}

    public function handle(StaffIdData $id, UpdateStaffProfileData $data): StaffData
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        $staff = $this->updateStaffProfile->handle($id, $data);
        Log::info('staff_profile_updated', [
            'staff_id' => $staff->id,
            'tenant_id' => $staff->tenant_id,
            'phone' => $staff->phone !== null ? ContactMask::phone($staff->phone) : null,
        ]);

        return $this->photoUrls->forStaff($staff);
    }
}

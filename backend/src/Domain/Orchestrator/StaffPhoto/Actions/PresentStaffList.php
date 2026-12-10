<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffPhoto\Support\StaffPhotoUrls;
use Domain\Team\Actions\ListStaff;
use Domain\Team\Data\StaffData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/** Panel team list with barber photo URLs (one ListImageUrls call for the whole list). */
final class PresentStaffList
{
    public function __construct(
        private readonly ListStaff $listStaff,
        private readonly StaffPhotoUrls $photoUrls,
    ) {}

    /** @return DataCollection<int, StaffData> */
    public function handle(): DataCollection
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->role === UserRole::Owner) {
            $staff = $this->listStaff->handle();
        } elseif ($user->role === UserRole::Barber) {
            $staff = $this->listStaff->handle($user->id);
        } else {
            throw new OwnerRequiredException;
        }

        return $this->photoUrls->forStaffList($staff);
    }
}

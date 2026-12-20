<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffHourOverride;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class DeleteStaffHourOverride
{
    public function handle(StaffIdData $staff, int $overrideId): void
    {
        Staff::query()->whereKey($staff->id)->first() ?? throw new StaffNotFoundException;

        $deleted = StaffHourOverride::query()
            ->where('staff_id', $staff->id)
            ->whereKey($overrideId)
            ->delete();

        if ($deleted === 0) {
            throw new NotFoundHttpException;
        }
    }
}

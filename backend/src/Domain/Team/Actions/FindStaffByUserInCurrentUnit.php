<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffData;
use Domain\Team\Models\Staff;
use Domain\Team\Support\StaffDataMapper;

/** The user's staff row in the current unit (tenant scope applies), never the one of another unit. */
final class FindStaffByUserInCurrentUnit
{
    public function handle(int $userId): ?StaffData
    {
        $staff = Staff::query()
            ->with('permissions')
            ->where('user_id', $userId)
            ->orderByDesc('active')
            ->orderByDesc('id')
            ->first();

        return $staff ? StaffDataMapper::toData($staff) : null;
    }
}

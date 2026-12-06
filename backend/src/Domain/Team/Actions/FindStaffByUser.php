<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffData;
use Domain\Team\Models\Staff;
use Domain\Team\Support\StaffDataMapper;

final class FindStaffByUser
{
    public function handle(int $userId): ?StaffData
    {
        $staff = Staff::withoutTenantScope()
            ->with('permissions')
            ->where('user_id', $userId)
            // After a move the person has a row per unit: the active one is where they work now (docs/decisoes/0003).
            ->orderByDesc('active')
            ->orderByDesc('id')
            ->first();

        return $staff ? StaffDataMapper::toData($staff) : null;
    }
}

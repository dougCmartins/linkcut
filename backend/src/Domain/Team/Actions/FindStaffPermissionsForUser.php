<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffPermissionsData;
use Domain\Team\Models\Staff;

/** Used by the HTTP money-redaction middleware (outside Domain imports). */
final class FindStaffPermissionsForUser
{
    public function handle(int $userId): ?StaffPermissionsData
    {
        $staff = Staff::withoutTenantScope()
            ->with('permissions')
            ->where('user_id', $userId)
            // After a move the person has a row per unit: the active one is where they work now (docs/decisoes/0003).
            ->orderByDesc('active')
            ->orderByDesc('id')
            ->first();
        if (! $staff?->permissions) {
            return null;
        }

        return new StaffPermissionsData(
            see_prices: (bool) $staff->permissions->see_prices,
            see_own_commission: (bool) $staff->permissions->see_own_commission,
            see_unit_agenda: (bool) $staff->permissions->see_unit_agenda,
            commission_view: $staff->permissions->commission_view ?? 'none',
            manage_own_blocks: (bool) $staff->permissions->manage_own_blocks,
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffAccessData;
use Domain\Team\Models\Staff;

/**
 * True when the user has staff records in the unit and none is active. Only the unit they enter counts: an old inactive
 * record of a barber moved away does not bar them there, and a user with no record in it is not a barber of it.
 */
final class IsStaffRemovedInUnit
{
    public function handle(StaffAccessData $data): bool
    {
        $counts = Staff::withoutTenantScope()
            ->where('user_id', $data->user_id)
            ->where('tenant_id', $data->tenant_id)
            ->selectRaw('count(*) as total, coalesce(sum(case when active then 1 else 0 end), 0) as active_total')
            ->first();

        return (int) $counts?->getAttribute('total') > 0 && (int) $counts?->getAttribute('active_total') === 0;
    }
}

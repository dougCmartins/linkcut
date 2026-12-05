<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffInviteData;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffInvite;

/** Every invite sent for barbers of the current unit (LGPD export). */
final class ListStaffInvites
{
    /** @return list<StaffInviteData> */
    public function handle(): array
    {
        return StaffInvite::query()
            ->whereIn('staff_id', Staff::query()->select('id'))
            ->orderBy('id')
            ->get()
            ->map(fn (StaffInvite $row): StaffInviteData => new StaffInviteData(
                id: $row->id,
                staff_id: (int) $row->staff_id,
                email: (string) $row->email,
                expires_at: $row->expires_at->toIso8601String(),
                accepted_at: $row->accepted_at?->toIso8601String(),
                created_at: $row->created_at->toIso8601String(),
            ))
            ->all();
    }
}

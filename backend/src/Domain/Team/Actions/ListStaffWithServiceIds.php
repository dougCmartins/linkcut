<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffServicesData;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffService;

/** Active barbers of the current unit with the ids of the services each one does: two queries, whatever the team size. */
final class ListStaffWithServiceIds
{
    /** @return list<StaffServicesData> */
    public function handle(): array
    {
        $staff = Staff::query()->where('active', true)->orderBy('id')->get(['id', 'name']);
        $byStaff = StaffService::query()
            ->whereIn('staff_id', $staff->pluck('id'))
            ->orderBy('service_id')
            ->get(['staff_id', 'service_id'])
            ->groupBy('staff_id');

        return $staff->map(fn (Staff $member): StaffServicesData => new StaffServicesData(
            staff_id: (int) $member->id,
            name: (string) $member->name,
            service_ids: ($byStaff->get($member->id) ?? collect())->pluck('service_id')->map(fn ($id): int => (int) $id)->all(),
        ))->all();
    }
}

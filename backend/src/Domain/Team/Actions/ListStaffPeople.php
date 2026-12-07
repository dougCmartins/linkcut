<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffPersonData;
use Domain\Team\Models\Staff;

/**
 * Staff rows read across units on purpose (brand report, a barber's other units): by ids, or every row of one person.
 * One query. The caller has already checked the brand or the person.
 */
final class ListStaffPeople
{
    /**
     * @param  list<int>  $staffIds
     * @return array<int, StaffPersonData> by staff id
     */
    public function byIds(array $staffIds): array
    {
        if ($staffIds === []) {
            return [];
        }

        return $this->map(Staff::withoutTenantScope()->whereKey($staffIds)->get(['id', 'tenant_id', 'user_id', 'name']));
    }

    /** @return array<int, StaffPersonData> every row of the person, by staff id */
    public function ofUser(int $userId): array
    {
        return $this->map(Staff::withoutTenantScope()->where('user_id', $userId)->orderBy('id')->get(['id', 'tenant_id', 'user_id', 'name']));
    }

    /**
     * @param  iterable<Staff>  $rows
     * @return array<int, StaffPersonData>
     */
    private function map(iterable $rows): array
    {
        $people = [];
        foreach ($rows as $row) {
            $people[$row->id] = new StaffPersonData(
                staff_id: $row->id,
                tenant_id: (int) $row->tenant_id,
                user_id: $row->user_id === null ? null : (int) $row->user_id,
                name: $row->name,
            );
        }

        return $people;
    }
}

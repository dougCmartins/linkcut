<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffMoveData;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffMove;
use Domain\Team\Support\StaffMoveMapper;

/** Every move that left or reached a barber of the current unit, oldest first (LGPD export, docs/decisoes/0003). */
final class ListUnitStaffMoves
{
    /** @return list<StaffMoveData> */
    public function handle(): array
    {
        $staffIds = Staff::query()->pluck('id')->all();
        if ($staffIds === []) {
            return [];
        }

        return StaffMove::query()
            ->where(fn ($query) => $query->whereIn('from_staff_id', $staffIds)->orWhereIn('to_staff_id', $staffIds))
            ->orderBy('id')
            ->get()
            ->map(fn (StaffMove $move): StaffMoveData => StaffMoveMapper::toData($move))
            ->values()
            ->all();
    }
}

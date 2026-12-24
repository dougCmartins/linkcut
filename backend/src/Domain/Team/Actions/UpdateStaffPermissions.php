<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Data\StaffPermissionsData;
use Domain\Team\Enums\CommissionView;
use Domain\Team\Exceptions\OwnerPermissionsLockedException;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Team\Support\StaffDataMapper;

final class UpdateStaffPermissions
{
    /** $ownerUserId: the account owner's login, whose own record takes no limits. */
    public function handle(StaffIdData $id, StaffPermissionsData $data, int $ownerUserId): StaffData
    {
        $staff = Staff::query()->whereKey($id->id)->first();
        if (! $staff) {
            throw new StaffNotFoundException;
        }
        if ((int) $staff->user_id === $ownerUserId) {
            throw new OwnerPermissionsLockedException;
        }

        StaffPermission::query()->updateOrCreate(
            ['staff_id' => $staff->id],
            array_filter([
                'see_prices' => $data->see_prices,
                // Kept in step with the 3-way choice, for the code that only asks "may they see it at all?".
                'see_own_commission' => $data->commissionView() !== CommissionView::None,
                'commission_view' => $data->commissionView()->value,
                'see_unit_agenda' => $data->see_unit_agenda,
                'manage_own_blocks' => $data->manage_own_blocks,
            ], static fn (mixed $value): bool => $value !== null),
        );

        return StaffDataMapper::toData($staff->fresh()->load('permissions'));
    }
}

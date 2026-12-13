<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Data\UpdateStaffProfileData;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Team\Models\Staff;
use Domain\Team\Support\StaffDataMapper;
use Spatie\LaravelData\Optional;

final class UpdateStaffProfile
{
    public function handle(StaffIdData $id, UpdateStaffProfileData $data): StaffData
    {
        $staff = Staff::query()->with('permissions')->whereKey($id->id)->first();
        if (! $staff) {
            throw new StaffNotFoundException;
        }

        $changes = [];
        if (! $data->phone instanceof Optional) {
            $changes['phone'] = $data->phone;
        }
        if (! $data->birthday instanceof Optional) {
            $changes['birthday'] = $data->birthday;
        }
        if ($changes !== []) {
            $staff->update($changes);
        }

        return StaffDataMapper::toData($staff->refresh()->load('permissions'));
    }
}

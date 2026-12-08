<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Team\Models\Staff;

/** Writes the barber photo image id on staff. Does not know Image (Settings). */
final class SetStaffAvatarImage
{
    public function handle(StaffIdData $id, ?int $imageId): void
    {
        $staff = Staff::query()->whereKey($id->id)->first();
        if (! $staff) {
            throw new StaffNotFoundException;
        }

        $staff->update(['avatar_image_id' => $imageId]);
    }
}

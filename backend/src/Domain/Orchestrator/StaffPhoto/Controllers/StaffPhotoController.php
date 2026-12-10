<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Controllers;

use Domain\Orchestrator\StaffPhoto\Actions\UpdateStaffPhoto;
use Domain\Orchestrator\StaffPhoto\Data\UpdateStaffPhotoData;
use Domain\Team\Data\StaffData;
use Illuminate\Http\Request;

final class StaffPhotoController
{
    public function update(int $id, Request $request, UpdateStaffPhoto $action): StaffData
    {
        $data = UpdateStaffPhotoData::from(UpdateStaffPhotoData::validate([
            'id' => $id,
            'image_id' => $request->input('image_id'),
        ]));

        return $action->handle($data);
    }
}

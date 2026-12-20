<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Controllers;

use Domain\Orchestrator\StaffSchedule\Actions\ManageStaffSchedule;
use Domain\Team\Data\ClearStaffTimeBlocksData;
use Domain\Team\Data\CreatedStaffHourOverrideData;
use Domain\Team\Data\CreatedStaffTimeBlockData;
use Domain\Team\Data\CreateStaffHourOverrideData;
use Domain\Team\Data\CreateStaffTimeBlockData;
use Domain\Team\Data\StaffBusinessHourData;
use Domain\Team\Data\StaffHourOverrideData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Data\StaffTimeBlockData;
use Domain\Team\Data\UpdateStaffHoursData;
use Domain\Team\Data\UpdateStaffServicesData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Spatie\LaravelData\DataCollection;

final class StaffScheduleController
{
    /** @return DataCollection<int, StaffBusinessHourData> */
    public function hours(int $id, ManageStaffSchedule $action): DataCollection
    {
        return $action->hours(self::staff($id));
    }

    /** @return DataCollection<int, StaffBusinessHourData> */
    public function updateHours(int $id, UpdateStaffHoursData $data, ManageStaffSchedule $action): DataCollection
    {
        return $action->updateHours(self::staff($id), $data);
    }

    /** @return array{service_ids: list<int>} */
    public function services(int $id, ManageStaffSchedule $action): array
    {
        return ['service_ids' => $action->services(self::staff($id))];
    }

    /** @return array{service_ids: list<int>} */
    public function updateServices(int $id, UpdateStaffServicesData $data, ManageStaffSchedule $action): array
    {
        return ['service_ids' => $action->updateServices(self::staff($id), $data)];
    }

    /** @return DataCollection<int, StaffTimeBlockData> */
    public function blocks(int $id, ManageStaffSchedule $action): DataCollection
    {
        return $action->blocks(self::staff($id));
    }

    public function storeBlock(int $id, CreateStaffTimeBlockData $data, ManageStaffSchedule $action): CreatedStaffTimeBlockData
    {
        return $action->createBlock(self::staff($id), $data);
    }

    /** Answers 200 (not the 201 Data gives POST): nothing is created. */
    public function clearBlocks(int $id, ClearStaffTimeBlocksData $data, ManageStaffSchedule $action): JsonResponse
    {
        return response()->json($action->clearBlocks(self::staff($id), $data));
    }

    public function destroyBlock(int $id, int $blockId, ManageStaffSchedule $action): Response
    {
        $action->deleteBlock(self::staff($id), $blockId);

        return response()->noContent();
    }

    /** @return DataCollection<int, StaffHourOverrideData> */
    public function hourOverrides(int $id, ManageStaffSchedule $action): DataCollection
    {
        return $action->hourOverrides(self::staff($id));
    }

    public function storeHourOverride(int $id, CreateStaffHourOverrideData $data, ManageStaffSchedule $action): CreatedStaffHourOverrideData
    {
        return $action->createHourOverride(self::staff($id), $data);
    }

    public function destroyHourOverride(int $id, int $overrideId, ManageStaffSchedule $action): Response
    {
        $action->deleteHourOverride(self::staff($id), $overrideId);

        return response()->noContent();
    }

    private static function staff(int $id): StaffIdData
    {
        return StaffIdData::from(StaffIdData::validate(['id' => $id]));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\ServiceStaff\Controllers;

use Domain\Orchestrator\ServiceStaff\Actions\ManageServiceStaff;
use Domain\Team\Data\ServiceStaffData;
use Domain\Team\Data\StaffServicesData;
use Domain\Team\Data\UpdateServiceStaffData;

final class ServiceStaffController
{
    /** @return list<StaffServicesData> */
    public function index(ManageServiceStaff $action): array
    {
        return $action->list();
    }

    public function update(int $serviceId, UpdateServiceStaffData $data, ManageServiceStaff $action): ServiceStaffData
    {
        return $action->update($serviceId, $data);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\ServiceStaff\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Settings\Actions\ShowService;
use Domain\Settings\Data\ServiceIdData;
use Domain\Team\Actions\ListStaffWithServiceIds;
use Domain\Team\Actions\UpdateServiceStaff;
use Domain\Team\Data\ServiceStaffData;
use Domain\Team\Data\StaffServicesData;
use Domain\Team\Data\UpdateServiceStaffData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;

/** Owner-only: which barbers do a service, edited from the service's screen. */
final class ManageServiceStaff
{
    public function __construct(
        private readonly ListStaffWithServiceIds $listStaff,
        private readonly UpdateServiceStaff $updateAction,
        private readonly ShowService $showService,
    ) {}

    /** @return list<StaffServicesData> */
    public function list(): array
    {
        $this->ensureOwner();

        return $this->listStaff->handle();
    }

    public function update(int $serviceId, UpdateServiceStaffData $data): ServiceStaffData
    {
        $this->ensureOwner();
        $this->showService->handle(new ServiceIdData($serviceId));

        return $this->updateAction->handle($serviceId, $data);
    }

    private function ensureOwner(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }
    }
}

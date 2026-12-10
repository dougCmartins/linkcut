<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Team\Actions\CreateStaffTimeBlock;
use Domain\Team\Actions\DeleteStaffTimeBlock;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Actions\FindStaffByUserInCurrentUnit;
use Domain\Team\Actions\ListStaffBusinessHours;
use Domain\Team\Actions\ListStaffServiceIds;
use Domain\Team\Actions\ListStaffTimeBlocks;
use Domain\Team\Actions\UpdateStaffBusinessHours;
use Domain\Team\Actions\UpdateStaffServices;
use Domain\Team\Data\CreateStaffTimeBlockData;
use Domain\Team\Data\StaffBusinessHourData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Data\StaffTimeBlockData;
use Domain\Team\Data\UpdateStaffHoursData;
use Domain\Team\Data\UpdateStaffServicesData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Team\Exceptions\StaffForbiddenException;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/** Owner-only CRUD for a barber's hours and services; time blocks also open to a barber with manage_own_blocks, on their own agenda. */
final class ManageStaffSchedule
{
    public function __construct(
        private readonly FindStaffById $findStaff,
        private readonly FindStaffByUserInCurrentUnit $findOwnStaff,
        private readonly ListStaffBusinessHours $listHours,
        private readonly UpdateStaffBusinessHours $updateHoursAction,
        private readonly ListStaffServiceIds $listServices,
        private readonly UpdateStaffServices $updateServicesAction,
        private readonly ListStaffTimeBlocks $listBlocks,
        private readonly CreateStaffTimeBlock $createBlockAction,
        private readonly DeleteStaffTimeBlock $deleteBlockAction,
    ) {}

    /** @return DataCollection<int, StaffBusinessHourData> */
    public function hours(StaffIdData $staff): DataCollection
    {
        $this->ensureOwner();
        $this->findStaff->handle($staff);

        return $this->listHours->handle($staff);
    }

    /** @return DataCollection<int, StaffBusinessHourData> */
    public function updateHours(StaffIdData $staff, UpdateStaffHoursData $data): DataCollection
    {
        $this->ensureOwner();
        $this->findStaff->handle($staff);

        return $this->updateHoursAction->handle($staff, $data);
    }

    /** @return list<int> */
    public function services(StaffIdData $staff): array
    {
        $this->ensureOwner();
        $this->findStaff->handle($staff);

        return $this->listServices->handle($staff);
    }

    /** @return list<int> */
    public function updateServices(StaffIdData $staff, UpdateStaffServicesData $data): array
    {
        $this->ensureOwner();
        $this->findStaff->handle($staff);

        return $this->updateServicesAction->handle($staff, $data);
    }

    /** @return DataCollection<int, StaffTimeBlockData> */
    public function blocks(StaffIdData $staff): DataCollection
    {
        $this->authorizeBlocks($staff);

        return $this->listBlocks->handle($staff);
    }

    public function createBlock(StaffIdData $staff, CreateStaffTimeBlockData $data): StaffTimeBlockData
    {
        $this->authorizeBlocks($staff);

        return $this->createBlockAction->handle($staff, $data);
    }

    public function deleteBlock(StaffIdData $staff, int $blockId): void
    {
        $this->authorizeBlocks($staff);
        $this->deleteBlockAction->handle($staff, $blockId);
    }

    /** Owner: any staff of the unit. Barber with manage_own_blocks in the current unit: only their own staff. */
    private function authorizeBlocks(StaffIdData $staff): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user !== null && $user->role === UserRole::Owner) {
            $this->findStaff->handle($staff);

            return;
        }

        $own = $user === null ? null : $this->findOwnStaff->handle($user->id);
        if ($own === null || ! $own->permissions->manage_own_blocks) {
            throw new OwnerRequiredException;
        }

        // Unknown or other-unit staff is a 404 before the ownership check.
        $this->findStaff->handle($staff);
        if ($own->id !== $staff->id) {
            throw new StaffForbiddenException;
        }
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

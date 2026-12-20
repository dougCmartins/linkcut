<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Actions;

use Carbon\CarbonImmutable;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Schedule\Actions\ListBusySlots;
use Domain\Schedule\Data\StaffBusyRangeData;
use Domain\Team\Actions\ClearStaffTimeBlocks;
use Domain\Team\Actions\CreateStaffHourOverride;
use Domain\Team\Actions\CreateStaffTimeBlock;
use Domain\Team\Actions\DeleteStaffHourOverride;
use Domain\Team\Actions\DeleteStaffTimeBlock;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Actions\FindStaffByUserInCurrentUnit;
use Domain\Team\Actions\ListStaffBusinessHours;
use Domain\Team\Actions\ListStaffHourOverrides;
use Domain\Team\Actions\ListStaffServiceIds;
use Domain\Team\Actions\ListStaffTimeBlocks;
use Domain\Team\Actions\UpdateStaffBusinessHours;
use Domain\Team\Actions\UpdateStaffServices;
use Domain\Team\Data\ClearStaffTimeBlocksData;
use Domain\Team\Data\ClearStaffTimeBlocksResultData;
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
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Team\Exceptions\StaffForbiddenException;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/** Owner-only CRUD for a barber's hours, hours overrides and services; time blocks also open to a barber with manage_own_blocks, on their own agenda. */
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
        private readonly ListBusySlots $busySlots,
        private readonly ClearStaffTimeBlocks $clearBlocksAction,
        private readonly ListStaffHourOverrides $listOverrides,
        private readonly CreateStaffHourOverride $createOverrideAction,
        private readonly DeleteStaffHourOverride $deleteOverrideAction,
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

    public function createBlock(StaffIdData $staff, CreateStaffTimeBlockData $data): CreatedStaffTimeBlockData
    {
        $this->authorizeBlocks($staff);
        $block = $this->createBlockAction->handle($staff, $data);

        return CreatedStaffTimeBlockData::fromBlock($block, $this->countConflicts($block));
    }

    public function deleteBlock(StaffIdData $staff, int $blockId): void
    {
        $this->authorizeBlocks($staff);
        $this->deleteBlockAction->handle($staff, $blockId);
    }

    public function clearBlocks(StaffIdData $staff, ClearStaffTimeBlocksData $data): ClearStaffTimeBlocksResultData
    {
        $this->authorizeBlocks($staff);

        return $this->clearBlocksAction->handle($staff, $data);
    }

    /** @return DataCollection<int, StaffHourOverrideData> */
    public function hourOverrides(StaffIdData $staff): DataCollection
    {
        $this->ensureOwner();
        $this->findStaff->handle($staff);

        return $this->listOverrides->handle($staff);
    }

    public function createHourOverride(StaffIdData $staff, CreateStaffHourOverrideData $data): CreatedStaffHourOverrideData
    {
        $this->ensureOwner();
        $this->findStaff->handle($staff);
        $override = $this->createOverrideAction->handle($staff, $data);

        return CreatedStaffHourOverrideData::fromOverride($override, $this->countBookingsOutside($override));
    }

    public function deleteHourOverride(StaffIdData $staff, int $overrideId): void
    {
        $this->ensureOwner();
        $this->findStaff->handle($staff);
        $this->deleteOverrideAction->handle($staff, $overrideId);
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

    /** Blocking bookings of the staff overlapping a one-off block (one query); null for weekly blocks. */
    private function countConflicts(StaffTimeBlockData $block): ?int
    {
        if ($block->recurrence === StaffTimeBlockRecurrence::Weekly) {
            return null;
        }

        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $block->starts_at);
        $end = CarbonImmutable::createFromFormat('Y-m-d H:i', $block->ends_at);
        $slots = $this->busySlots->forStaff(new StaffBusyRangeData(
            staff_id: $block->staff_id,
            from: $start->format('Y-m-d'),
            to: $end->format('Y-m-d'),
        ));

        return collect($slots->items())
            ->filter(fn ($slot): bool => $slot->date.' '.$slot->starts_at < $block->ends_at && $slot->date.' '.$slot->ends_at > $block->starts_at)
            ->count();
    }

    /**
     * Blocking bookings of the staff in the period that the new hours leave out (one query): all of them when closed;
     * otherwise those starting before opening, ending after closing or overlapping the break.
     */
    private function countBookingsOutside(StaffHourOverrideData $override): int
    {
        $slots = $this->busySlots->forStaff(new StaffBusyRangeData(
            staff_id: $override->staff_id,
            from: $override->starts_on,
            to: $override->ends_on,
        ));

        return collect($slots->items())
            ->filter(function ($slot) use ($override): bool {
                if (! $override->is_open) {
                    return true;
                }
                $start = substr((string) $slot->starts_at, 0, 5);
                $end = substr((string) $slot->ends_at, 0, 5);
                $insideBreak = $override->break_starts_at !== null && $override->break_ends_at !== null
                    && $start < $override->break_ends_at && $end > $override->break_starts_at;

                return $start < (string) $override->opens_at || $end > (string) $override->closes_at || $insideBreak;
            })
            ->count();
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

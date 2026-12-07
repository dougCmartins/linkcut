<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffAgenda\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Schedule\Data\AgendaScopeData;
use Domain\Team\Actions\FindStaffByUser;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Support\Facades\Auth;

/**
 * Which bookings the signed-in user may read: the owner sees the whole unit; a barber sees their own, or the whole
 * unit when the owner granted see_unit_agenda; a barber with no staff record in this unit sees nothing.
 */
final class ResolveAgendaScope
{
    public function __construct(
        private readonly FindStaffByUser $findStaff,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(): AgendaScopeData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return AgendaScopeData::none();
        }

        if ($user->role === UserRole::Owner) {
            return AgendaScopeData::wholeUnit();
        }

        $staff = $this->findStaff->handle($user->id);
        if ($staff === null || $staff->tenant_id !== $this->currentTenant->id()) {
            return AgendaScopeData::none();
        }

        return $staff->permissions->see_unit_agenda
            ? AgendaScopeData::wholeUnit()
            : AgendaScopeData::ofStaff($staff->id);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CommissionReport\Actions;

use Domain\Finance\Actions\ListOpenCommissionEntries;
use Domain\Finance\Data\OpenCommissionEntryData;
use Domain\Finance\Exceptions\CommissionForbiddenException;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\CommissionReport\Data\PreviousUnitCommissionData;
use Domain\Team\Actions\FindStaffPermissionsForUser;
use Domain\Team\Actions\ListStaffPeople;
use Domain\Team\Data\StaffPersonData;
use Domain\Tenant\Actions\ListTenantsByIds;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Data\TenantData;
use Domain\Tenant\Data\TenantIdsData;
use Illuminate\Support\Facades\Auth;

/**
 * "Filial anterior" (docs/decisoes/0003 P4): the signed-in barber's commissions at the other units where they have a
 * row, not yet in a closed period there; read only, only their own, only with "see_own_commission" at their unit now.
 */
final class ShowPreviousUnitsCommission
{
    public function __construct(
        private readonly CurrentTenant $currentTenant,
        private readonly FindStaffPermissionsForUser $findPermissions,
        private readonly ListStaffPeople $listPeople,
        private readonly ListOpenCommissionEntries $listEntries,
        private readonly ListTenantsByIds $listTenants,
    ) {}

    /** @return list<PreviousUnitCommissionData> */
    public function handle(): array
    {
        $user = Auth::user();
        if (! $user instanceof User || $user->role !== UserRole::Barber) {
            throw new CommissionForbiddenException;
        }
        if (! $this->findPermissions->handle($user->id)?->see_own_commission) {
            throw new CommissionForbiddenException;
        }

        $otherRows = array_filter($this->listPeople->ofUser($user->id), fn (StaffPersonData $row): bool => $row->tenant_id !== $this->currentTenant->id());
        $entries = collect($this->listEntries->handle(array_keys($otherRows)))->groupBy('tenant_id');
        if ($entries->isEmpty()) {
            return [];
        }
        $names = collect($this->listTenants->handle(new TenantIdsData(ids: $entries->keys()->map(fn ($id): int => (int) $id)->all()))->all())
            ->mapWithKeys(fn (TenantData $unit): array => [$unit->id => $unit->name]);

        return $entries->map(fn ($unitEntries, $unitId): PreviousUnitCommissionData => new PreviousUnitCommissionData(
            unit_id: (int) $unitId,
            unit_name: (string) $names->get((int) $unitId, ''),
            total_amount_in_cents: (int) $unitEntries->sum(fn (OpenCommissionEntryData $entry): int => $entry->amount_in_cents),
            entries: $unitEntries->values()->all(),
        ))->values()->all();
    }
}

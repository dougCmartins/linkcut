<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Actions;

use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferCandidateData;
use Illuminate\Support\Facades\DB;

/**
 * Barbers who can become the account owner: same organization (user and unit), `role=barber`, with a login
 * (`staff.user_id` filled: a pending invite has none) and an active, not removed, staff row. One query, whatever the
 * team size (the unit name comes by join); a barber active in more than one unit shows once.
 */
final class ListOwnershipCandidates
{
    /** @return list<OwnershipTransferCandidateData> */
    public function handle(int $organizationId, ?int $userId = null): array
    {
        return DB::table('staff')
            ->join('tenants', 'tenants.id', '=', 'staff.tenant_id')
            ->join('users', 'users.id', '=', 'staff.user_id')
            ->where('tenants.organization_id', $organizationId)
            ->where('users.organization_id', $organizationId)
            ->where('users.role', 'barber')
            ->where('staff.active', true)
            ->whereNull('staff.removed_at')
            ->when($userId !== null, fn ($query) => $query->where('users.id', $userId))
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name')
            ->selectRaw('users.id as user_id, users.name as name, MIN(tenants.name) as unit_name')
            ->get()
            ->map(fn (object $row): OwnershipTransferCandidateData => new OwnershipTransferCandidateData(
                user_id: (int) $row->user_id,
                name: (string) $row->name,
                unit_name: (string) $row->unit_name,
            ))
            ->values()
            ->all();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Organization\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Orchestrator\Organization\Data\OrganizationSummaryData;
use Domain\Orchestrator\Organization\Data\UnitData;
use Domain\Tenant\Exceptions\TenantNotResolvedException;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/** The brand and the units the user may open: every one for the owner, only their own for a barber (as in ResolveTenant). */
final class ShowOrganization
{
    public function handle(): OrganizationSummaryData
    {
        $user = Auth::user();
        $organizationId = $user?->organization_id;
        if (! $organizationId) {
            throw new TenantNotResolvedException;
        }

        $organization = Organization::query()->findOrFail($organizationId);
        $units = Tenant::query()
            ->where('organization_id', $organization->id)
            ->when($user->role === UserRole::Barber, fn (Builder $query) => $query->whereKey($user->tenant_id))
            ->orderByDesc('is_main')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'is_main'])
            ->map(fn (Tenant $tenant): UnitData => new UnitData(
                id: $tenant->id,
                name: $tenant->name,
                slug: $tenant->slug,
                is_main: $tenant->is_main,
            ))
            ->values()
            ->all();

        return new OrganizationSummaryData(
            id: $organization->id,
            type: $organization->type,
            name: $organization->name,
            slug: $organization->slug,
            units: $units,
        );
    }
}

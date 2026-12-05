<?php

declare(strict_types=1);

namespace Domain\Tenant\Actions;

use Domain\Tenant\Data\OrganizationData;
use Domain\Tenant\Data\OrganizationSummaryData;
use Domain\Tenant\Data\OrganizationUnitData;
use Domain\Tenant\Data\TenantIdData;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;

final class ShowTenantOrganization
{
    public function handle(TenantIdData $data): OrganizationSummaryData
    {
        $tenant = Tenant::query()->findOrFail($data->tenant_id);
        $organization = Organization::query()->with('units')->findOrFail($tenant->organization_id);

        return new OrganizationSummaryData(
            organization: new OrganizationData(
                id: $organization->id,
                owner_user_id: $organization->owner_user_id,
                type: $organization->type,
                name: $organization->name,
                slug: $organization->slug,
            ),
            units: $organization->units
                ->sortBy('id')
                ->map(fn (Tenant $unit): OrganizationUnitData => new OrganizationUnitData(
                    id: $unit->id,
                    name: (string) $unit->name,
                    slug: (string) $unit->slug,
                    is_main: (bool) $unit->is_main,
                ))
                ->values()
                ->all(),
        );
    }
}

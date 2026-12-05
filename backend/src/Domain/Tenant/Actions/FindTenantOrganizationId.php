<?php

declare(strict_types=1);

namespace Domain\Tenant\Actions;

use Domain\Tenant\Models\Tenant;

/** The brand (organization) a unit belongs to, or null. */
final class FindTenantOrganizationId
{
    public function handle(int $tenantId): ?int
    {
        $organizationId = Tenant::query()->whereKey($tenantId)->value('organization_id');

        return $organizationId === null ? null : (int) $organizationId;
    }
}

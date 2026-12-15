<?php

declare(strict_types=1);

namespace Domain\Tenant\Actions;

use Domain\Tenant\Data\OrganizationOwnerChangeData;
use Domain\Tenant\Models\Organization;

/** Writes `organizations.owner_user_id`, the owner every brand-level reader (booking push, loans, new units) looks at. */
final class ChangeOrganizationOwner
{
    public function handle(OrganizationOwnerChangeData $data): void
    {
        Organization::query()->whereKey($data->organization_id)->update(['owner_user_id' => $data->owner_user_id]);
    }
}

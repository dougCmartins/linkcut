<?php

declare(strict_types=1);

namespace Domain\Tenant\Actions;

use Domain\Tenant\Models\Organization;

/** Removes a brand that has no units left (LGPD account deletion). */
final class DeleteOrganization
{
    public function handle(int $organizationId): void
    {
        Organization::query()->whereKey($organizationId)->whereDoesntHave('units')->delete();
    }
}

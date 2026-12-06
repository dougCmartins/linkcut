<?php

declare(strict_types=1);

namespace Domain\Tenant\Actions;

use Domain\Tenant\Models\Organization;

/** The login of the brand's owner (who is told about what the brand does on its own, e.g. a loan's return). */
final class ShowOrganizationOwnerId
{
    public function handle(int $organizationId): ?int
    {
        $ownerId = Organization::query()->whereKey($organizationId)->value('owner_user_id');

        return $ownerId === null ? null : (int) $ownerId;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tenant\Data;

use Spatie\LaravelData\Data;

/** The organization passes to another owner. */
final class OrganizationOwnerChangeData extends Data
{
    public function __construct(
        public readonly int $organization_id,
        public readonly int $owner_user_id,
    ) {}
}

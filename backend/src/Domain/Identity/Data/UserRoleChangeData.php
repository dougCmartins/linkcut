<?php

declare(strict_types=1);

namespace Domain\Identity\Data;

use Domain\Identity\Enums\UserRole;
use Spatie\LaravelData\Data;

/** A user gets a new role (the account owner hand-over swaps two of them). */
final class UserRoleChangeData extends Data
{
    public function __construct(
        public readonly int $user_id,
        public readonly UserRole $role,
    ) {}
}

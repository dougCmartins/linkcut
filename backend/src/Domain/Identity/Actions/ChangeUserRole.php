<?php

declare(strict_types=1);

namespace Domain\Identity\Actions;

use Domain\Identity\Data\UserRoleChangeData;
use Domain\Identity\Models\User;

/** Sets the role only. Sessions stay open: the role is read on every request, so the change is felt at once. */
final class ChangeUserRole
{
    public function handle(UserRoleChangeData $data): void
    {
        User::query()->whereKey($data->user_id)->update(['role' => $data->role->value]);
    }
}

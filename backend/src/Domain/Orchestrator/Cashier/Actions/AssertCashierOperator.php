<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;

/** Only the owner operates the cash register. First line of every Action of this flow, before any read. */
final class AssertCashierOperator
{
    public function handle(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }
    }
}

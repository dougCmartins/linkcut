<?php

declare(strict_types=1);

namespace Domain\Identity\Contracts;

/**
 * Asked at sign-in and refresh whether a user is barred from the unit they enter (docs/planos/conta-e-acesso, D5).
 * Identity does not know the team: the Orchestrator implements it (a domain never imports another).
 */
interface StaffAccessGate
{
    /** True when the user has a staff record in the unit and none of them is active. */
    public function isRemoved(int $userId, int $tenantId): bool;
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\SignIn\Support;

use Domain\Identity\Contracts\StaffAccessGate;
use Domain\Team\Actions\IsStaffRemovedInUnit;
use Domain\Team\Data\StaffAccessData;

/** Identity asks, Team answers: one constant query on the staff table (no N+1). */
final class TeamStaffAccessGate implements StaffAccessGate
{
    public function __construct(private readonly IsStaffRemovedInUnit $isStaffRemoved) {}

    public function isRemoved(int $userId, int $tenantId): bool
    {
        return $this->isStaffRemoved->handle(new StaffAccessData(user_id: $userId, tenant_id: $tenantId));
    }
}

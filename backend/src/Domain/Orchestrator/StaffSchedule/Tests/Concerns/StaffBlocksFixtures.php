<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Tests\Concerns;

use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\StaffPermission;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Tenant\Context\CurrentTenant;

trait StaffBlocksFixtures
{
    use ScheduleFixtures;

    protected function grantOwnBlocks(User $owner, int $staffId, bool $granted = true): void
    {
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffPermission::query()->where('staff_id', $staffId)->update(['manage_own_blocks' => $granted]));
    }

    protected function blockFor(User $owner, int $staffId): StaffTimeBlock
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): StaffTimeBlock => StaffTimeBlock::query()->create([
            'staff_id' => $staffId,
            'starts_at' => '2026-10-20 10:00',
            'ends_at' => '2026-10-20 11:00',
        ]));
    }

    protected function blockCount(User $owner): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => StaffTimeBlock::query()->count());
    }

    /** @return array{starts_at: string, ends_at: string} */
    protected function payload(): array
    {
        return ['starts_at' => '2026-10-21 10:00', 'ends_at' => '2026-10-21 11:00'];
    }
}

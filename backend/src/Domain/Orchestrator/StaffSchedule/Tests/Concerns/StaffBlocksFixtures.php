<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Tests\Concerns;

use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\StaffBusinessHour;
use Domain\Team\Models\StaffPermission;
use Domain\Team\Models\StaffService;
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

    /** Ids of every block in the unit, sorted, to assert exactly what exists. @return list<int> */
    protected function blockIds(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => StaffTimeBlock::query()->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all());
    }

    /** Exact hours and services rows of a staff, to assert nothing changed. @return array{hours: array<int, mixed>, services: array<int, mixed>} */
    protected function staffSnapshot(User $owner, int $staffId): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            'hours' => StaffBusinessHour::query()->where('staff_id', $staffId)->orderBy('id')->get()->toArray(),
            'services' => StaffService::query()->where('staff_id', $staffId)->orderBy('id')->get()->toArray(),
        ]);
    }

    /** @return array{starts_at: string, ends_at: string} */
    protected function payload(): array
    {
        return ['starts_at' => '2026-10-21 10:00', 'ends_at' => '2026-10-21 11:00'];
    }

    /** Period that covers the block created by blockFor(). @return array{starts_at: string, ends_at: string} */
    protected function clearPayload(): array
    {
        return ['starts_at' => '2026-10-20 00:00', 'ends_at' => '2026-10-21 00:00'];
    }
}

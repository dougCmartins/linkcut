<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\StaffService;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StaffServicesTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_empty_list_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $before = $this->linkedServiceIds($owner, $staffId);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->putJson("/api/team/staff/{$staffId}/services", ['service_ids' => []]);

        // Assert
        $response->assertStatus(422);
        $this->assertNotEmpty($before);
        $this->assertSame($before, $this->linkedServiceIds($owner, $staffId));
    }

    /** @return list<int> */
    private function linkedServiceIds(User $owner, int $staffId): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => StaffService::query()
            ->where('staff_id', $staffId)->orderBy('service_id')->pluck('service_id')->map(fn ($id): int => (int) $id)->all());
    }
}

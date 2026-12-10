<?php

declare(strict_types=1);

namespace Domain\Orchestrator\PublicBooking\Tests\Feature;

use Domain\Orchestrator\StaffSchedule\Tests\Concerns\StaffBlocksFixtures;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ClearBlocksFreesAvailabilityTest extends TestCase
{
    use RefreshDatabase;
    use StaffBlocksFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('08:00');
    }

    public function test_cleared_slot_is_bookable(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffTimeBlock::query()->create([
            'staff_id' => $staffId,
            'starts_at' => '2026-10-20 14:00',
            'ends_at' => '2026-10-20 16:00',
        ]));
        $url = '/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte').'&staff_id='.$staffId;
        $blockedTimes = collect($this->getJson($url)->json('days'))->keyBy('date')['2026-10-20']['times'];
        $this->actingAsOwner($owner);

        // Act
        $clear = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", ['starts_at' => '2026-10-20 00:00', 'ends_at' => '2026-10-21 00:00']);
        $freedTimes = collect($this->getJson($url)->json('days'))->keyBy('date')['2026-10-20']['times'];

        // Assert
        $clear->assertOk()->assertJsonPath('removed', 1);
        $this->assertNotContains('14:00', $blockedTimes);
        $this->assertContains('14:00', $freedTimes);
    }
}

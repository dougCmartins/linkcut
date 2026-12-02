<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffMove\Tests\Feature;

use Domain\Notification\Jobs\SendPushToUsers;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\StaffMove;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** The move in the barber's push and in the LGPD export and deletion of a unit (docs/decisoes/0003, notes for every step). */
final class StaffMovePrivacyTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
        Queue::fake();
    }

    public function test_the_moved_barber_gets_a_push_on_the_devices_of_the_origin(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [$barber, $staff] = $this->teamBarber($owner);

        // Act
        $this->move($staff->id, $branchId)->assertCreated();

        // Assert
        Queue::assertPushed(SendPushToUsers::class, fn (SendPushToUsers $job): bool => $job->data->tenant_id === $owner->tenant_id
            && $job->data->user_ids === [$barber->id]
            && str_contains($job->data->message->body, '19/10'));
    }

    public function test_both_units_export_the_move_and_another_brand_does_not(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        $other = $this->barbershop('outra');
        [$barber, $staff] = $this->teamBarber($owner);
        $this->move($staff->id, $branchId)->assertCreated();

        // Act
        $origin = $this->getJson('/api/account/export');
        $branch = $this->getJson('/api/account/export', ['X-Unit' => (string) $branchId]);
        $this->actingAsOwner($other);
        $foreign = $this->getJson('/api/account/export');

        // Assert
        $origin->assertOk()->assertJsonCount(1, 'team_moves')->assertJsonPath('team_moves.0.user_id', $barber->id)->assertJsonPath('team_moves.0.kind', 'transfer');
        $branch->assertOk()->assertJsonCount(1, 'team_moves')->assertJsonPath('team_moves.0.from_staff_id', $staff->id);
        $foreign->assertOk()->assertJsonCount(0, 'team_moves');
    }

    public function test_deleting_the_destination_unit_takes_its_moves_with_it(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [, $staff] = $this->teamBarber($owner);
        $this->move($staff->id, $branchId)->assertCreated();

        // Act
        $response = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => 'rafael-centro'], ['X-Unit' => (string) $branchId]);

        // Assert
        $response->assertNoContent();
        $this->assertSame(0, StaffMove::query()->count());
    }
}

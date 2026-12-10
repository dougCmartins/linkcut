<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffSchedule\Tests\Concerns\StaffBlocksFixtures;
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ClearStaffTimeBlocksTest extends TestCase
{
    use RefreshDatabase;
    use StaffBlocksFixtures;

    private function blockAt(User $owner, int $staffId, string $start, string $end, bool $weekly = false): StaffTimeBlock
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): StaffTimeBlock => StaffTimeBlock::query()->create([
            'staff_id' => $staffId,
            'starts_at' => $start,
            'ends_at' => $end,
            'recurrence' => $weekly ? StaffTimeBlockRecurrence::Weekly : null,
            'weekdays' => $weekly ? [2] : null,
        ]));
    }

    public function test_removes_blocks_fully_inside_period(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $this->blockAt($owner, $staffId, '2026-10-20 10:00', '2026-10-20 11:00');
        $edge = $this->blockAt($owner, $staffId, '2026-10-20 00:00', '2026-10-21 00:00');
        $outside = $this->blockAt($owner, $staffId, '2026-10-25 10:00', '2026-10-25 11:00');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $this->clearPayload());

        // Assert
        $response->assertOk()->assertExactJson(['removed' => 2, 'recurring_untouched' => 0]);
        $this->assertSame([$outside->id], $this->blockIds($owner));
        $this->assertNotSame($edge->id, $outside->id);
    }

    public function test_keeps_blocks_crossing_the_edge(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $startCross = $this->blockAt($owner, $staffId, '2026-10-19 23:00', '2026-10-20 01:00');
        $endCross = $this->blockAt($owner, $staffId, '2026-10-20 23:00', '2026-10-21 01:00');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $this->clearPayload());

        // Assert
        $response->assertOk()->assertJsonPath('removed', 0);
        $this->assertSame([$startCross->id, $endCross->id], $this->blockIds($owner));
    }

    public function test_only_affects_chosen_staff(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        [, $otherId] = $this->barberStaff($owner);
        $this->blockFor($owner, $staffId);
        $others = $this->blockFor($owner, $otherId);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $this->clearPayload());

        // Assert
        $response->assertOk()->assertJsonPath('removed', 1);
        $this->assertSame([$others->id], $this->blockIds($owner));
    }

    public function test_recurring_blocks_are_untouched(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $weekly = $this->blockAt($owner, $staffId, '2026-10-20 14:00', '2026-10-20 18:00', weekly: true);
        $oneOff = $this->blockFor($owner, $staffId);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $this->clearPayload());

        // Assert
        $response->assertOk()->assertExactJson(['removed' => 1, 'recurring_untouched' => 1]);
        $this->assertSame([$weekly->id], $this->blockIds($owner));
        $this->assertNotSame($oneOff->id, $weekly->id);
    }

    /** @return array<string, array{array<string, string>}> */
    public static function invalidPeriods(): array
    {
        return [
            'ends before start' => [['starts_at' => '2026-10-21 00:00', 'ends_at' => '2026-10-20 00:00']],
            'ends equal start' => [['starts_at' => '2026-10-20 00:00', 'ends_at' => '2026-10-20 00:00']],
            'wrong format' => [['starts_at' => '2026-10-20', 'ends_at' => '2026-10-21']],
            'missing ends_at' => [['starts_at' => '2026-10-20 00:00']],
        ];
    }

    /** @param array<string, string> $payload */
    #[DataProvider('invalidPeriods')]
    public function test_validates_period(array $payload): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $block = $this->blockFor($owner, $staffId);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $payload);

        // Assert
        $response->assertStatus(422);
        $this->assertSame([$block->id], $this->blockIds($owner));
    }

    public function test_rejects_period_over_366_days(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $block = $this->blockFor($owner, $staffId);
        $this->actingAsOwner($owner);

        // Act
        $tooLong = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", ['starts_at' => '2026-01-01 00:00', 'ends_at' => '2027-01-02 00:01']);
        $exact = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", ['starts_at' => '2026-01-01 00:00', 'ends_at' => '2027-01-02 00:00']);

        // Assert
        $tooLong->assertStatus(422)->assertJsonValidationErrors('ends_at');
        $exact->assertOk()->assertJsonPath('removed', 1);
        $this->assertSame([], $this->blockIds($owner));
        $this->assertNotNull($block->id);
    }

    public function test_empty_period_returns_zero(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $this->clearPayload());

        // Assert
        $response->assertOk()->assertExactJson(['removed' => 0, 'recurring_untouched' => 0]);
    }

    public function test_batch_uses_one_count_and_one_delete_query(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        foreach (range(1, 5) as $hour) {
            $this->blockAt($owner, $staffId, sprintf('2026-10-20 %02d:00', $hour), sprintf('2026-10-20 %02d:30', $hour));
        }
        $this->actingAsOwner($owner);
        DB::enableQueryLog();

        // Act
        $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $this->clearPayload())->assertOk()->assertJsonPath('removed', 5);

        // Assert
        $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql): bool => str_contains($sql, 'staff_time_blocks'));
        $this->assertSame(1, $queries->filter(fn (string $sql): bool => str_starts_with($sql, 'delete'))->count());
        $this->assertSame(1, $queries->filter(fn (string $sql): bool => str_contains($sql, 'count(*)'))->count());
    }
}

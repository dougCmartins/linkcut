<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffSchedule\Tests\Feature;

use Domain\Orchestrator\StaffSchedule\Tests\Concerns\StaffBlocksFixtures;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StaffBlocksAuthorizationTest extends TestCase
{
    use RefreshDatabase;
    use StaffBlocksFixtures;

    /** @return array<string, array{string, string}> One row per route. */
    public static function blockRoutes(): array
    {
        return [
            'list' => ['GET', ''],
            'create' => ['POST', ''],
            'delete' => ['DELETE', '/{block}'],
            'clear' => ['POST', '/clear'],
        ];
    }

    #[DataProvider('blockRoutes')]
    public function test_barber_without_permission_is_rejected(string $method, string $suffix): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $block = $this->blockFor($owner, $staffId);
        $this->actingAsOwner($barber);
        $url = "/api/team/staff/{$staffId}/blocks".str_replace('{block}', (string) $block->id, $suffix);

        // Act
        $response = $this->json($method, $url, match (true) {
            $suffix === '/clear' => $this->clearPayload(),
            $method === 'POST' => $this->payload(),
            default => [],
        });

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertSame([$block->id], $this->blockIds($owner));
    }

    public function test_barber_with_permission_creates_own_block(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $staffId);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks", $this->payload());

        // Assert
        $response->assertSuccessful()->assertJsonPath('staff_id', $staffId);
        $stored = app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffTimeBlock::query()->sole());
        $this->assertSame($staffId, $stored->staff_id);
        $this->assertSame($owner->tenant_id, (int) $stored->tenant_id);
    }

    public function test_barber_with_permission_lists_and_deletes_own_block(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [, $colleagueId] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $staffId);
        $own = $this->blockFor($owner, $staffId);
        $colleagueBlock = $this->blockFor($owner, $colleagueId);
        $this->actingAsOwner($barber);

        // Act
        $list = $this->getJson("/api/team/staff/{$staffId}/blocks");
        $delete = $this->deleteJson("/api/team/staff/{$staffId}/blocks/{$own->id}");

        // Assert
        $list->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $own->id);
        $delete->assertNoContent();
        $this->assertSame([$colleagueBlock->id], $this->blockIds($owner));
    }

    public function test_barber_with_permission_clears_own_blocks(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [, $colleagueId] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $staffId);
        $this->blockFor($owner, $staffId);
        $colleagueBlock = $this->blockFor($owner, $colleagueId);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson("/api/team/staff/{$staffId}/blocks/clear", $this->clearPayload());

        // Assert
        $response->assertOk()->assertExactJson(['removed' => 1, 'recurring_untouched' => 0]);
        $this->assertSame([$colleagueBlock->id], $this->blockIds($owner));
    }

    public function test_barber_cannot_touch_another_staff(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [, $colleagueId] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $staffId);
        $block = $this->blockFor($owner, $colleagueId);
        $this->actingAsOwner($barber);

        // Act
        $responses = [
            $this->getJson("/api/team/staff/{$colleagueId}/blocks"),
            $this->postJson("/api/team/staff/{$colleagueId}/blocks", $this->payload()),
            $this->deleteJson("/api/team/staff/{$colleagueId}/blocks/{$block->id}"),
            $this->postJson("/api/team/staff/{$colleagueId}/blocks/clear", $this->clearPayload()),
        ];

        // Assert
        foreach ($responses as $response) {
            $response->assertForbidden()->assertJsonPath('code', 'STAFF_FORBIDDEN');
        }
        $this->assertSame([$block->id], $this->blockIds($owner));
    }

    public function test_owner_keeps_full_access(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);

        // Act
        $create = $this->postJson("/api/team/staff/{$staffId}/blocks", $this->payload());
        $list = $this->getJson("/api/team/staff/{$staffId}/blocks");
        $delete = $this->deleteJson("/api/team/staff/{$staffId}/blocks/".$create->json('id'));

        // Assert
        $create->assertSuccessful();
        $list->assertOk()->assertJsonCount(1);
        $delete->assertNoContent();
        $this->assertSame(0, $this->blockCount($owner));
    }

    public function test_delete_with_wrong_staff_keeps_block(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        [, $otherId] = $this->barberStaff($owner);
        $block = $this->blockFor($owner, $otherId);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->deleteJson("/api/team/staff/{$staffId}/blocks/{$block->id}");

        // Assert
        $response->assertNotFound();
        $this->assertSame([$block->id], $this->blockIds($owner));
    }

    public function test_barber_keeps_no_access_to_hours_and_services(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $staffId);
        $before = $this->staffSnapshot($owner, $staffId);
        $this->actingAsOwner($barber);

        // Act
        $responses = [
            $this->getJson("/api/team/staff/{$staffId}/hours"),
            $this->putJson("/api/team/staff/{$staffId}/hours", ['weekly_hours' => [['weekday' => 1, 'is_open' => true, 'opens_at' => '09:00', 'closes_at' => '18:00']]]),
            $this->getJson("/api/team/staff/{$staffId}/services"),
            $this->putJson("/api/team/staff/{$staffId}/services", ['service_ids' => [1]]),
        ];

        // Assert
        foreach ($responses as $response) {
            $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        }
        $this->assertSame($before, $this->staffSnapshot($owner, $staffId));
    }
}

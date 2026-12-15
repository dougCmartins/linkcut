<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Notifications\OwnershipTransferRequestedNotification;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Hand-over of the account owner role: request, state and cancel (accept and decline close in T10). */
final class RequestOwnershipTransferTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const URL = '/api/organization/ownership-transfer';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
    }

    public function test_owner_requests_transfer_to_eligible_barber(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'password']);

        // Assert
        $response->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('from_user.user_id', $owner->id)
            ->assertJsonPath('to_user.user_id', $barber->id)
            ->assertJsonPath('to_user.name', $barber->name);
        $transfer = OwnershipTransfer::query()->sole();
        $this->assertSame($owner->organization_id, $transfer->organization_id);
        $this->assertTrue($transfer->expires_at->equalTo(now()->addDays(7)));
        $this->assertSame($transfer->expires_at->toIso8601String(), $response->json('expires_at'));
        Notification::assertSentTo($barber, OwnershipTransferRequestedNotification::class);
        Notification::assertSentToTimes($barber, OwnershipTransferRequestedNotification::class, 1);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
    }

    public function test_wrong_password_creates_nothing(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'errada123']);

        // Assert
        $response->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertSame(0, OwnershipTransfer::query()->count());
        Notification::assertNothingSent();
    }

    public function test_barber_cannot_request_transfer(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        [$other] = $this->barberStaff($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson(self::URL, ['to_user_id' => $other->id, 'password' => 'password']);

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertSame(0, OwnershipTransfer::query()->count());
    }

    public function test_ineligible_targets_are_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $removed = $this->barberWith($owner, ['active' => false, 'removed_at' => now()]);
        $movedAway = $this->barberWith($owner, ['active' => false]);
        $noStaffRow = User::factory()->create([
            'tenant_id' => $owner->tenant_id, 'organization_id' => $owner->organization_id, 'role' => UserRole::Barber,
        ]);
        $otherOrgOwner = $this->barbershop('outra');
        [$otherOrgBarber] = $this->barberStaff($otherOrgOwner);
        $this->actingAsOwner($owner);
        $targets = [
            'the owner herself' => $owner->id,
            'removed staff' => $removed->id,
            'staff switched off by a move' => $movedAway->id,
            'a user without a staff row (pending invite has no user at all)' => $noStaffRow->id,
            'a user that does not exist' => 999999,
            'another organization' => $otherOrgBarber->id,
        ];

        foreach ($targets as $label => $userId) {
            // Act
            $response = $this->postJson(self::URL, ['to_user_id' => $userId, 'password' => 'password']);

            // Assert
            $response->assertUnprocessable()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_INVALID_TARGET');
            $this->assertSame(0, OwnershipTransfer::query()->count(), $label);
            $this->travel(1)->minutes(); // the password limiter allows 5 tries a minute
        }
        Notification::assertNothingSent();
    }

    public function test_only_one_pending_transfer(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$first] = $this->barberStaff($owner);
        [$second] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->postJson(self::URL, ['to_user_id' => $first->id, 'password' => 'password'])->assertCreated();

        // Act
        $again = $this->postJson(self::URL, ['to_user_id' => $second->id, 'password' => 'password']);

        // Assert
        $again->assertConflict()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_PENDING');
        $this->assertSame(1, OwnershipTransfer::query()->count());
        Notification::assertNotSentTo($second, OwnershipTransferRequestedNotification::class);
    }

    public function test_an_expired_pending_transfer_does_not_block_a_new_one(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$first] = $this->barberStaff($owner);
        [$second] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->postJson(self::URL, ['to_user_id' => $first->id, 'password' => 'password'])->assertCreated();
        $this->travelTo(now()->addDays(8));

        // Act
        $response = $this->postJson(self::URL, ['to_user_id' => $second->id, 'password' => 'password']);

        // Assert
        $response->assertCreated();
        $this->assertSame(OwnershipTransferStatus::Expired, OwnershipTransfer::query()->where('to_user_id', $first->id)->sole()->status);
        $this->assertSame(OwnershipTransferStatus::Pending, OwnershipTransfer::query()->where('to_user_id', $second->id)->sole()->status);
    }

    public function test_wrong_password_attempts_are_throttled(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        foreach (range(1, 5) as $ignored) {
            $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'errada123'])->assertUnprocessable();
        }

        // Act
        $response = $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'password']);

        // Assert
        $response->assertStatus(429);
        $this->assertSame(0, OwnershipTransfer::query()->count());
    }

    public function test_a_transfer_requested_8_days_ago_expires_on_read(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'password'])->assertCreated();
        $this->travelTo(now()->addDays(8));

        // Act
        $ownerSees = $this->getJson(self::URL);
        $this->actingAsOwner($barber);
        $targetSees = $this->getJson(self::URL);

        // Assert
        $ownerSees->assertOk()->assertJsonPath('pending', null);
        $targetSees->assertOk()->assertJsonPath('incoming', null);
        $transfer = OwnershipTransfer::query()->sole();
        $this->assertSame(OwnershipTransferStatus::Expired, $transfer->status);
        $this->assertNull($transfer->pending_organization_id);
        $this->assertNotNull($transfer->resolved_at);
    }

    public function test_the_database_refuses_two_pending_transfers_of_one_organization(): void
    {
        // Arrange: the guarantee under concurrency does not depend on the Action's check.
        $owner = $this->barbershop();
        [$first] = $this->barberStaff($owner);
        [$second] = $this->barberStaff($owner);
        $row = fn (User $to): array => [
            'organization_id' => $owner->organization_id, 'from_user_id' => $owner->id, 'to_user_id' => $to->id,
            'status' => 'pending', 'pending_organization_id' => $owner->organization_id, 'expires_at' => now()->addDays(7),
        ];
        OwnershipTransfer::query()->create($row($first));

        // Act
        $insert = fn () => OwnershipTransfer::query()->create($row($second));

        // Assert
        $this->expectException(QueryException::class);
        $insert();
    }

    public function test_transfer_is_scoped_to_the_organization(): void
    {
        // Arrange: organization B has a pending transfer to its own barber.
        $ownerB = $this->barbershop('marca-b');
        [$barberB] = $this->barberStaff($ownerB);
        $this->actingAsOwner($ownerB);
        $this->postJson(self::URL, ['to_user_id' => $barberB->id, 'password' => 'password'])->assertCreated();
        $ownerA = $this->barbershop('marca-a');
        [$barberA] = $this->barberStaff($ownerA);

        // Act
        $this->actingAsOwner($ownerA);
        $state = $this->getJson(self::URL);
        $cancel = $this->postJson(self::URL.'/cancel');
        $takeForeignBarber = $this->postJson(self::URL, ['to_user_id' => $barberB->id, 'password' => 'password']);
        $own = $this->postJson(self::URL, ['to_user_id' => $barberA->id, 'password' => 'password']);
        $this->actingAsOwner($barberB);
        $incomingForB = $this->getJson(self::URL);

        // Assert
        $state->assertOk()->assertJsonPath('pending', null)->assertJsonCount(1, 'candidates')->assertJsonPath('candidates.0.user_id', $barberA->id);
        $cancel->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        $takeForeignBarber->assertUnprocessable()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_INVALID_TARGET');
        $own->assertCreated();
        $this->assertSame(OwnershipTransferStatus::Pending, OwnershipTransfer::query()->where('organization_id', $ownerB->organization_id)->sole()->status);
        $incomingForB->assertOk()->assertJsonPath('incoming.to_user.user_id', $barberB->id);
    }

    public function test_a_foreign_barber_is_never_a_candidate_even_without_a_pending_transfer(): void
    {
        // Arrange
        $ownerA = $this->barbershop('marca-a');
        $ownerB = $this->barbershop('marca-b');
        [$barberB] = $this->barberStaff($ownerB);
        $this->actingAsOwner($ownerA);

        // Act
        $response = $this->postJson(self::URL, ['to_user_id' => $barberB->id, 'password' => 'password']);

        // Assert
        $response->assertUnprocessable()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_INVALID_TARGET');
        $this->assertSame(0, OwnershipTransfer::query()->count());
    }

    public function test_no_candidates_for_an_individual_account(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson(self::URL);

        // Assert
        $response->assertOk()->assertExactJson(['pending' => null, 'candidates' => [], 'incoming' => null]);
    }

    public function test_candidates_come_from_every_unit_of_the_organization_with_the_unit_name(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$main] = $this->barberStaff($owner);
        $branch = Tenant::factory()->create(['organization_id' => $owner->organization_id, 'is_main' => false, 'name' => 'Filial Centro']);
        $branchBarber = User::factory()->create([
            'tenant_id' => $owner->tenant_id, 'organization_id' => $owner->organization_id, 'role' => UserRole::Barber,
        ]);
        app(CurrentTenant::class)->run($branch->id, fn () => Staff::query()->create(['user_id' => $branchBarber->id, 'name' => $branchBarber->name, 'active' => true]));
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson(self::URL);

        // Assert
        $response->assertOk()->assertJsonCount(2, 'candidates');
        $byUser = collect($response->json('candidates'))->keyBy('user_id');
        $this->assertSame('Filial Centro', $byUser[$branchBarber->id]['unit_name']);
        $this->assertSame((string) Tenant::query()->whereKey($owner->tenant_id)->value('name'), $byUser[$main->id]['unit_name']);
        $this->assertFalse($byUser->has($owner->id));
    }

    public function test_owner_cancels_and_target_declines(): void
    {
        // Arrange: AC38, both halves: the owner cancels, then the target declines a new request.
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'password'])->assertCreated();

        // Act
        $cancel = $this->postJson(self::URL.'/cancel');
        $ownerSees = $this->getJson(self::URL);
        $this->actingAsOwner($barber);
        $targetSees = $this->getJson(self::URL);
        $barberCancel = $this->postJson(self::URL.'/cancel');
        $afterCancelAccept = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        $cancel->assertOk()->assertJsonPath('status', 'canceled');
        $transfer = OwnershipTransfer::query()->sole();
        $this->assertSame(OwnershipTransferStatus::Canceled, $transfer->status);
        $this->assertNotNull($transfer->resolved_at);
        $this->assertNull($transfer->pending_organization_id);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
        $this->assertSame($owner->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
        $ownerSees->assertJsonPath('pending', null);
        $targetSees->assertJsonPath('incoming', null);
        $barberCancel->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $afterCancelAccept->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        $this->actingAsOwner($owner);
        $this->postJson(self::URL.'/cancel')->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'password'])->assertCreated();

        // Act: the target declines the new request
        $this->actingAsOwner($barber);
        $decline = $this->postJson(self::URL.'/decline');
        $accept = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        $decline->assertOk()->assertJsonPath('status', 'declined');
        $accept->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        $this->assertSame([OwnershipTransferStatus::Canceled, OwnershipTransferStatus::Declined], OwnershipTransfer::query()->orderBy('id')->get()->map->status->all());
        $this->assertNull(OwnershipTransfer::query()->orderByDesc('id')->first()->pending_organization_id);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
        $this->assertSame($owner->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
    }

    public function test_deleting_the_account_removes_transfers(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'password'])->assertCreated();
        $other = $this->barbershop('outra');
        [$otherBarber] = $this->barberStaff($other);
        $this->actingAsOwner($other);
        $this->postJson(self::URL, ['to_user_id' => $otherBarber->id, 'password' => 'password'])->assertCreated();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => 'rafael']);

        // Assert
        $response->assertNoContent();
        $this->assertSame([$other->organization_id], OwnershipTransfer::query()->pluck('organization_id')->all());
    }

    /** @param array<string, mixed> $staff */
    private function barberWith(User $owner, array $staff): User
    {
        [$barber, $staffId] = $this->barberStaff($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->whereKey($staffId)->update($staff));

        return $barber;
    }
}

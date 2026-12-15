<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Notification\Jobs\SendPushToUsers;
use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;
use Domain\Orchestrator\OwnershipTransfer\Notifications\OwnershipTransferAcceptedNotification;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

/** Hand-over of the account owner role: the target accepts or declines (the request side is in RequestOwnershipTransferTest). */
final class AcceptOwnershipTransferTest extends TestCase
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

    /** @return array{0: User, 1: User, 2: int} the owner, the target barber and the target's staff id, with a pending request */
    private function pendingTransfer(string $slug = 'rafael'): array
    {
        $owner = $this->barbershop($slug);
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'password'])->assertCreated();

        return [$owner, $barber, $staffId];
    }

    private function staffOf(User $user): Staff
    {
        return app(CurrentTenant::class)->run($user->tenant_id, fn () => Staff::query()->with('permissions')->where('user_id', $user->id)->sole());
    }

    public function test_accept_swaps_owner_and_keeps_old_owner_as_barber(): void
    {
        // Arrange
        [$owner, $barber] = $this->pendingTransfer();
        $oldStaffId = $this->staffOf($owner)->id;
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->whereKey($oldStaffId)->update(['active' => false, 'removed_at' => now()]));
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffPermission::query()->where('staff_id', $oldStaffId)->update(['see_prices' => true]));
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        $response->assertOk()->assertJsonPath('status', 'accepted');
        $this->assertSame($barber->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
        $this->assertSame(UserRole::Owner, $barber->fresh()->role);
        $this->assertSame(UserRole::Barber, $owner->fresh()->role);
        $transfer = OwnershipTransfer::query()->sole();
        $this->assertSame(OwnershipTransferStatus::Accepted, $transfer->status);
        $this->assertNull($transfer->pending_organization_id);
        $this->assertNotNull($transfer->resolved_at);
        $oldStaff = $this->staffOf($owner);
        $this->assertSame($oldStaffId, $oldStaff->id);
        $this->assertTrue($oldStaff->active);
        $this->assertNull($oldStaff->removed_at);
        $this->assertFalse($oldStaff->permissions->see_prices);
        $this->assertFalse($oldStaff->permissions->see_own_commission);
        $this->assertFalse($oldStaff->permissions->see_unit_agenda);
        $this->assertSame($owner->tenant_id, $owner->fresh()->tenant_id);
        $this->assertSame($barber->tenant_id, $barber->fresh()->tenant_id);
    }

    public function test_old_owner_loses_owner_routes_and_new_owner_gains_them(): void
    {
        // Arrange
        [$owner, $barber] = $this->pendingTransfer();
        $this->actingAsOwner($barber);
        $this->postJson(self::URL.'/accept', ['password' => 'password'])->assertOk();
        $invite = ['name' => 'Novo Barbeiro', 'email' => 'novo@example.com'];

        // Act
        $this->actingAsOwner($owner->fresh());
        $oldOwnerTry = $this->postJson('/api/team/staff', $invite);
        $this->actingAsOwner($barber->fresh());
        $newOwnerTry = $this->postJson('/api/team/staff', $invite);

        // Assert
        $oldOwnerTry->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertTrue($newOwnerTry->isSuccessful(), 'the new owner can invite staff');
        $owners = User::query()->where('organization_id', $owner->organization_id)->where('role', UserRole::Owner->value)->pluck('id')->all();
        $this->assertSame([$barber->id], $owners);
        $this->assertSame($barber->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
    }

    public function test_new_booking_push_goes_to_the_new_owner(): void
    {
        // Arrange
        [$owner, $barber, $staffId] = $this->pendingTransfer();
        $this->actingAsOwner($barber);
        $this->postJson(self::URL.'/accept', ['password' => 'password'])->assertOk();
        Queue::fake();
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $staffId));

        // Act: booking on the new owner's own row; staff and brand owner are the same person now
        $this->postJson('/api/public/rafael/booking-requests', [
            'client_name' => 'Ana Souza', 'client_whatsapp' => '11912345678', 'client_email' => 'joao@example.com',
            'service_ids' => [$this->serviceId($owner, 'Corte')], 'staff_id' => $staffId,
            'date' => '2026-10-20', 'time' => '10:00',
        ])->assertCreated();

        // Assert: the push targets the new owner; the old owner is no longer the brand owner
        Queue::assertPushed(SendPushToUsers::class, fn (SendPushToUsers $job): bool => $job->data->user_ids === [$barber->id]
            && ! in_array($owner->id, $job->data->user_ids, true));
    }

    public function test_only_the_target_can_accept(): void
    {
        // Arrange
        [$owner, $barber] = $this->pendingTransfer();
        [$other] = $this->barberStaff($owner);

        // Act
        $this->actingAsOwner($other);
        $byOther = $this->postJson(self::URL.'/accept', ['password' => 'password']);
        $this->actingAsOwner($owner);
        $byOwner = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        foreach ([$byOther, $byOwner] as $response) {
            $response->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        }
        $this->assertSame(OwnershipTransferStatus::Pending, OwnershipTransfer::query()->sole()->status);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
        $this->assertSame($owner->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
        Notification::assertNotSentTo($other, OwnershipTransferAcceptedNotification::class);
    }

    public function test_accept_and_decline_are_scoped_to_the_organization(): void
    {
        // Arrange: another organization has a request aimed at its own barber
        [, $barber] = $this->pendingTransfer();
        $strangerOwner = $this->barbershop('outra');
        [$stranger] = $this->barberStaff($strangerOwner);

        // Act
        $this->actingAsOwner($stranger);
        $accept = $this->postJson(self::URL.'/accept', ['password' => 'password']);
        $decline = $this->postJson(self::URL.'/decline');

        // Assert
        $accept->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        $decline->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        $this->assertSame(OwnershipTransferStatus::Pending, OwnershipTransfer::query()->sole()->status);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
    }

    public function test_wrong_password_changes_nothing(): void
    {
        // Arrange
        [$owner, $barber] = $this->pendingTransfer();
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson(self::URL.'/accept', ['password' => 'errada123']);

        // Assert
        $response->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertSame(OwnershipTransferStatus::Pending, OwnershipTransfer::query()->sole()->status);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
        Notification::assertNotSentTo([$owner, $barber], OwnershipTransferAcceptedNotification::class);
    }

    public function test_expired_transfer_cannot_be_accepted(): void
    {
        // Arrange
        [$owner, $barber] = $this->pendingTransfer();
        $this->travel(8)->days();
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        $response->assertUnprocessable()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_EXPIRED');
        $transfer = OwnershipTransfer::query()->sole();
        $this->assertSame(OwnershipTransferStatus::Expired, $transfer->status);
        $this->assertNull($transfer->pending_organization_id);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
        $this->assertSame($owner->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
        Notification::assertNotSentTo($barber, OwnershipTransferAcceptedNotification::class);
    }

    public function test_accept_is_atomic(): void
    {
        // Arrange: the last step (the old owner's staff row) fails after the roles and the owner were written
        [$owner, $barber] = $this->pendingTransfer();
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->where('user_id', $owner->id)->update(['active' => false]));
        $this->actingAsOwner($barber);
        Staff::updating(function (): never {
            throw new RuntimeException('boom');
        });

        // Act
        $response = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        $response->assertStatus(500);
        $transfer = OwnershipTransfer::query()->sole();
        $this->assertSame(OwnershipTransferStatus::Pending, $transfer->status);
        $this->assertSame($owner->organization_id, $transfer->pending_organization_id);
        $this->assertNull($transfer->resolved_at);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
        $this->assertSame($owner->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
        Notification::assertNotSentTo([$owner, $barber], OwnershipTransferAcceptedNotification::class);
        Staff::flushEventListeners();
    }

    public function test_double_accept_is_idempotent(): void
    {
        // Arrange
        [$owner, $barber] = $this->pendingTransfer();
        $this->actingAsOwner($barber);

        // Act
        $first = $this->postJson(self::URL.'/accept', ['password' => 'password']);
        $second = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        $first->assertOk();
        $second->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        $this->assertSame($barber->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
        $this->assertSame(UserRole::Owner, $barber->fresh()->role);
        $this->assertSame(UserRole::Barber, $owner->fresh()->role);
        Notification::assertSentToTimes($barber, OwnershipTransferAcceptedNotification::class, 1);
        Notification::assertSentToTimes($owner, OwnershipTransferAcceptedNotification::class, 1);
    }

    public function test_both_are_notified_on_accept(): void
    {
        // Arrange
        [$owner, $barber] = $this->pendingTransfer();
        $shopName = (string) Organization::query()->findOrFail($owner->organization_id)->name;
        $this->actingAsOwner($barber);

        // Act
        $this->postJson(self::URL.'/accept', ['password' => 'password'])->assertOk();

        // Assert
        $check = function (OwnershipTransferAcceptedNotification $n, bool $forNewOwner) use ($shopName): bool {
            return $n->forNewOwner === $forNewOwner && $n->shopName === $shopName && $n->date === '19/10/2026';
        };
        Notification::assertSentTo($barber, OwnershipTransferAcceptedNotification::class, fn ($n) => $check($n, true));
        Notification::assertSentTo($owner, OwnershipTransferAcceptedNotification::class, fn ($n) => $check($n, false));
        $mail = (new OwnershipTransferAcceptedNotification(true, $owner->name, $shopName, '19/10/2026'))->toMail($barber);
        $this->assertStringContainsString($shopName, $mail->subject);
        $this->assertStringContainsString('19/10/2026', implode(' ', $mail->introLines));
    }

    public function test_target_declines_and_can_no_longer_accept(): void
    {
        // Arrange
        [$owner, $barber] = $this->pendingTransfer();
        $this->actingAsOwner($barber);

        // Act
        $decline = $this->postJson(self::URL.'/decline');
        $accept = $this->postJson(self::URL.'/accept', ['password' => 'password']);
        $declineAgain = $this->postJson(self::URL.'/decline');

        // Assert
        $decline->assertOk()->assertJsonPath('status', 'declined');
        $accept->assertNotFound()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_NOT_FOUND');
        $declineAgain->assertNotFound();
        $transfer = OwnershipTransfer::query()->sole();
        $this->assertSame(OwnershipTransferStatus::Declined, $transfer->status);
        $this->assertNull($transfer->pending_organization_id);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
        $this->assertSame($owner->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
        $this->actingAsOwner($owner);
        $this->postJson(self::URL, ['to_user_id' => $barber->id, 'password' => 'password'])->assertCreated();
    }

    public function test_target_no_longer_eligible_cannot_accept(): void
    {
        // Arrange: the target's staff row was switched off after the request
        [$owner, $barber, $staffId] = $this->pendingTransfer();
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->whereKey($staffId)->update(['active' => false]));
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        $response->assertUnprocessable()->assertJsonPath('code', 'OWNERSHIP_TRANSFER_INVALID_TARGET');
        $transfer = OwnershipTransfer::query()->sole();
        $this->assertSame(OwnershipTransferStatus::Canceled, $transfer->status);
        $this->assertNull($transfer->pending_organization_id);
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
        $this->assertSame(UserRole::Barber, $barber->fresh()->role);
        $this->assertSame($owner->id, Organization::query()->findOrFail($owner->organization_id)->owner_user_id);
        Notification::assertNotSentTo([$owner, $barber], OwnershipTransferAcceptedNotification::class);
    }

    public function test_old_owner_without_staff_record_becomes_active_barber(): void
    {
        // Arrange: legacy owner with no staff row at all
        [$owner, $barber] = $this->pendingTransfer();
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->where('user_id', $owner->id)->delete());
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson(self::URL.'/accept', ['password' => 'password']);

        // Assert
        $response->assertOk();
        $staff = $this->staffOf($owner);
        $this->assertTrue($staff->active);
        $this->assertFalse($staff->permissions->see_prices);
        $this->assertFalse($staff->permissions->see_own_commission);
        $this->assertFalse($staff->permissions->see_unit_agenda);
        $this->assertGreaterThan(0, DB::table('staff_business_hours')->where('staff_id', $staff->id)->count());
        $this->assertSame(UserRole::Barber, $owner->fresh()->role);
    }
}

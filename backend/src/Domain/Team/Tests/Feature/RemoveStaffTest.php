<?php

declare(strict_types=1);

namespace Domain\Team\Tests\Feature;

use Domain\Identity\Models\RefreshToken;
use Domain\Identity\Tests\Concerns\SignsIn;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** The "Removidos" bin (docs/decisoes/0010): remove = turn off + removed_at; restore clears it; nothing is deleted. */
final class RemoveStaffTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use SignsIn;
    use StaffMoveFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparePassport();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
    }

    public function test_owner_removes_staff_and_it_leaves_booking(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $this->getJson('/api/public/rafael/staff')->assertJsonFragment(['id' => $staff->id]);

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false]);

        // Assert
        $response->assertOk()->assertJsonPath('active', false);
        $this->assertNotNull($response->json('removed_at'));
        $row = $this->staffRow($owner->tenant_id, $staff->id);
        $this->assertFalse($row->active);
        $this->assertNotNull($row->removed_at);
        $this->assertNotContains($staff->id, array_column($this->getJson('/api/public/rafael/staff')->json(), 'id'));
        $listed = collect($this->getJson('/api/team/staff')->assertOk()->json())->firstWhere('id', $staff->id);
        $this->assertNotNull($listed['removed_at']);
    }

    public function test_owner_restores_staff(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => true]);

        // Assert
        $response->assertOk()->assertJsonPath('active', true)->assertJsonPath('removed_at', null);
        $row = $this->staffRow($owner->tenant_id, $staff->id);
        $this->assertTrue($row->active);
        $this->assertNull($row->removed_at);
        $this->assertNull($row->removed_by);
        $this->getJson('/api/public/rafael/staff')->assertJsonFragment(['id' => $staff->id]);
    }

    public function test_removing_never_deletes_rows(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->bookingRequest($owner, '2026-10-19', '09:00', BookingStatus::Completed, attributes: ['staff_id' => $staff->id]);
        $this->actingAsOwner($owner);
        $before = $this->counts();

        // Act
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();

        // Assert
        $this->assertSame($before, $this->counts());
        $this->assertSame(1, BookingRequest::query()->withoutGlobalScopes()->where('staff_id', $staff->id)->count());
    }

    public function test_no_delete_route_for_staff(): void
    {
        // Arrange
        $routes = collect(Route::getRoutes()->getRoutes());

        // Act
        $deletes = $routes->filter(fn ($route): bool => in_array('DELETE', $route->methods(), true) && str_contains($route->uri(), 'staff')
            && ! str_contains($route->uri(), 'blocks')
            && ! str_contains($route->uri(), 'hour-overrides'));

        // Assert
        $this->assertSame([], $deletes->map(fn ($route): string => $route->uri())->values()->all());
    }

    public function test_owner_cannot_remove_self(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $ownStaffId = $this->ownerStaffId($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->patchJson("/api/team/staff/{$ownStaffId}/active", ['active' => false]);

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'CANNOT_DEACTIVATE_SELF');
        $this->assertNull($this->staffRow($owner->tenant_id, $ownStaffId)->removed_at);
    }

    public function test_barber_cannot_remove_or_restore(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [$barber, $staff] = $this->teamBarber($owner);
        [, $other] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$other}/active", ['active' => false])->assertOk();
        $this->actingAsOwner($barber);

        // Act
        $remove = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false]);
        $restore = $this->patchJson("/api/team/staff/{$other}/active", ['active' => true]);

        // Assert
        $remove->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $restore->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertTrue($this->staffRow($owner->tenant_id, $staff->id)->active);
        $this->assertNotNull($this->staffRow($owner->tenant_id, $other)->removed_at);
    }

    public function test_staff_deactivated_by_a_move_is_not_listed_as_removed(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [, $staff] = $this->teamBarber($owner);

        // Act
        $this->move($staff->id, $branchId)->assertCreated();

        // Assert
        $row = $this->staffRow($owner->tenant_id, $staff->id);
        $this->assertFalse($row->active);
        $this->assertNull($row->removed_at);
        $listed = collect($this->getJson('/api/team/staff')->assertOk()->json())->firstWhere('id', $staff->id);
        $this->assertNull($listed['removed_at']);
    }

    public function test_remove_and_restore_are_tenant_scoped(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $stranger = $this->barbershop('outra');
        [, $foreign] = $this->teamBarber($stranger);
        $this->actingAsOwner($owner);

        // Act
        $remove = $this->patchJson("/api/team/staff/{$foreign->id}/active", ['active' => false]);
        $restore = $this->patchJson("/api/team/staff/{$foreign->id}/active", ['active' => true]);

        // Assert
        $remove->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $restore->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $row = $this->staffRow($stranger->tenant_id, $foreign->id);
        $this->assertTrue($row->active);
        $this->assertNull($row->removed_at);
    }

    public function test_removed_at_backfill(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [, $moved] = $this->teamBarber($owner);
        $this->move($moved->id, $branchId)->assertCreated();
        $stamp = '2026-05-01 08:00:00';
        $legacy = DB::table('staff')->insertGetId([
            'tenant_id' => $owner->tenant_id, 'name' => 'Legado', 'active' => false, 'created_at' => $stamp, 'updated_at' => $stamp,
        ]);
        $active = DB::table('staff')->insertGetId([
            'tenant_id' => $owner->tenant_id, 'name' => 'Ativo', 'active' => true, 'created_at' => $stamp, 'updated_at' => $stamp,
        ]);

        // Act
        (require database_path('migrations/2026_12_12_100000_add_removal_to_staff_table.php'))->backfill();

        // Assert
        $this->assertSame($stamp, (string) DB::table('staff')->where('id', $legacy)->value('removed_at'));
        $this->assertNull(DB::table('staff')->where('id', $active)->value('removed_at'));
        $this->assertNull(DB::table('staff')->where('id', $moved->id)->value('removed_at'));
    }

    public function test_removing_staff_already_off_by_a_move_does_not_stamp_removed_at(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [, $staff] = $this->teamBarber($owner);
        $this->move($staff->id, $branchId)->assertCreated();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false]);

        // Assert
        $response->assertOk()->assertJsonPath('active', false)->assertJsonPath('removed_at', null);
        $row = $this->staffRow($owner->tenant_id, $staff->id);
        $this->assertNull($row->removed_at);
        $this->assertNull($row->removed_by);
        $listed = collect($this->getJson('/api/team/staff')->assertOk()->json())->firstWhere('id', $staff->id);
        $this->assertNull($listed['removed_at']);
    }

    public function test_removing_already_removed_staff_keeps_original_removed_at(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();
        $original = $this->staffRow($owner->tenant_id, $staff->id)->removed_at;
        $this->travel(2)->hours();

        // Act
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();

        // Assert
        $this->assertTrue($original->equalTo($this->staffRow($owner->tenant_id, $staff->id)->removed_at));
    }

    public function test_remove_and_restore_do_not_reach_staff_of_another_unit_of_the_same_brand(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        $branchStaffId = app(CurrentTenant::class)->run($branchId, fn (): int => Staff::query()->create(['name' => 'Da filial', 'active' => true])->id);
        $this->actingAsOwner($owner);

        // Act
        $remove = $this->patchJson("/api/team/staff/{$branchStaffId}/active", ['active' => false]);
        $restore = $this->patchJson("/api/team/staff/{$branchStaffId}/active", ['active' => true]);

        // Assert
        $remove->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $restore->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $row = $this->staffRow($branchId, $branchStaffId);
        $this->assertTrue($row->active);
        $this->assertNull($row->removed_at);
    }

    public function test_removed_at_backfill_skips_staff_that_is_the_target_of_a_move(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [, $staff] = $this->teamBarber($owner);
        $this->move($staff->id, $branchId)->assertCreated();
        $targetId = (int) DB::table('staff_moves')->value('to_staff_id');
        DB::table('staff')->where('id', $targetId)->update(['active' => false, 'removed_at' => null]);

        // Act
        (require database_path('migrations/2026_12_12_100000_add_removal_to_staff_table.php'))->backfill();

        // Assert
        $this->assertNull(DB::table('staff')->where('id', $targetId)->value('removed_at'));
    }

    public function test_move_back_to_a_removed_row_clears_the_removal_mark(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [$barber, $staff] = $this->teamBarber($owner);
        $this->move($staff->id, $branchId)->assertCreated();
        $destinationId = (int) DB::table('staff_moves')->value('to_staff_id');
        $unit = ['X-Unit' => (string) $branchId];
        $this->patchJson("/api/team/staff/{$destinationId}/active", ['active' => false], $unit)->assertOk();
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => true])->assertOk();
        $this->assertNotNull($this->staffRow($branchId, $destinationId)->removed_at);

        // Act
        $this->move($staff->id, $branchId)->assertCreated();

        // Assert
        $row = $this->staffRow($branchId, $destinationId);
        $this->assertTrue($row->active);
        $this->assertNull($row->removed_at);
        $this->assertNull($row->removed_by);
    }

    public function test_removal_is_refused_with_upcoming_appointments(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [$barber, $staff] = $this->teamBarber($owner);
        $session = $this->signIn($barber);
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staff->id]);
        $this->actingAsOwner($owner);
        $before = $this->counts();

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false]);

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'STAFF_HAS_UPCOMING_APPOINTMENTS')
            ->assertJsonPath('data.appointments.0.id', $booking->id)
            ->assertJsonPath('data.appointments.0.date', '2026-10-19')
            ->assertJsonPath('data.appointments.0.starts_at', '15:00')
            ->assertJsonPath('data.appointments.0.client_name', 'Ana Souza');
        $row = $this->staffRow($owner->tenant_id, $staff->id);
        $this->assertTrue($row->active);
        $this->assertNull($row->removed_at);
        $this->assertSame(1, $barber->tokens()->where('revoked', false)->count());
        $this->assertSame(1, RefreshToken::query()->where('user_id', $barber->id)->whereNull('revoked_at')->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($session['access_token'])->getJson('/api/me')->assertOk();
        $this->assertSame($before, $this->counts());
        $this->assertContains($staff->id, array_column($this->getJson('/api/public/rafael/staff')->json(), 'id'));
    }

    public function test_restore_is_not_blocked_by_upcoming_appointments(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();
        $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Pending, attributes: ['staff_id' => $staff->id]);

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => true]);

        // Assert
        $response->assertOk()->assertJsonPath('active', true)->assertJsonPath('removed_at', null);
    }

    public function test_bookings_that_do_not_belong_to_the_barber_here_do_not_block_removal(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-20', '09:00', BookingStatus::Completed, attributes: ['staff_id' => $staff->id]);
        $this->bookingRequest($owner, '2026-10-12', '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staff->id]);
        $stranger = $this->barbershop('outra');
        $this->bookingRequest($stranger, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false]);

        // Assert
        $response->assertOk()->assertJsonPath('active', false);
        $this->assertNotNull($this->staffRow($owner->tenant_id, $staff->id)->removed_at);
    }

    public function test_restore_is_refused_when_active_in_another_unit(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();
        $userId = $this->staffRow($owner->tenant_id, $staff->id)->user_id;
        app(CurrentTenant::class)->run($branchId, fn () => Staff::query()->create(['user_id' => $userId, 'name' => 'João Barbeiro', 'active' => true]));

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => true]);

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'STAFF_ACTIVE_ELSEWHERE');
        $row = $this->staffRow($owner->tenant_id, $staff->id);
        $this->assertFalse($row->active);
        $this->assertNotNull($row->removed_at);
    }

    public function test_restore_is_allowed_when_the_other_row_of_the_login_is_inactive(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();
        $userId = $this->staffRow($owner->tenant_id, $staff->id)->user_id;
        app(CurrentTenant::class)->run($branchId, fn () => Staff::query()->create(['user_id' => $userId, 'name' => 'João Barbeiro', 'active' => false]));

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => true]);

        // Assert
        $response->assertOk()->assertJsonPath('active', true);
    }

    private function staffRow(int $tenantId, int $staffId): Staff
    {
        return app(CurrentTenant::class)->run($tenantId, fn () => Staff::query()->findOrFail($staffId));
    }

    /** @return array{staff: int, commission_entries: int, bookings: int} */
    private function counts(): array
    {
        return [
            'staff' => DB::table('staff')->count(),
            'commission_entries' => DB::table('commission_entries')->count(),
            'bookings' => DB::table((new BookingRequest)->getTable())->count(),
        ];
    }
}

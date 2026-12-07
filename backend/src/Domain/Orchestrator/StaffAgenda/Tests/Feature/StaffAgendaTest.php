<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffAgenda\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Team\Actions\CreateOwnerStaff;
use Domain\Team\Data\NewOwnerStaffData;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

final class StaffAgendaTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
    }

    private function actingAsUser(User $user): void
    {
        $this->app['auth']->forgetGuards();
        Passport::actingAs($user);
    }

    /** @param  array<int, array<string, mixed>>  $items */
    private function times(array $items): array
    {
        return array_map(fn (array $item): string => $item['date'].' '.$item['starts_at'], $items);
    }

    public function test_barber_without_the_key_gets_only_own_pending_requests(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner);
        $this->bookingRequest($owner, '2026-10-20', '10:00');
        $this->bookingRequest($owner, '2026-10-20', '11:00', attributes: ['staff_id' => $barberStaffId]);
        $this->actingAsUser($barber);

        // Act
        $response = $this->getJson('/api/schedule/requests?status=pending');

        // Assert
        $response->assertOk();
        $this->assertSame(['2026-10-20 11:00'], $this->times($response->json()));
        $response->assertJsonPath('0.staff_id', $barberStaffId);
    }

    public function test_barber_without_the_key_gets_only_own_confirmed_requests(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner);
        [, $otherStaffId] = $this->barberStaff($owner);
        $this->bookingRequest($owner, '2026-10-20', '10:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-20', '12:00', BookingStatus::Confirmed, attributes: ['staff_id' => $otherStaffId]);
        $this->bookingRequest($owner, '2026-10-21', '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $this->actingAsUser($barber);

        // Act
        $response = $this->getJson('/api/schedule/requests?status=confirmed');

        // Assert
        $response->assertOk();
        $this->assertSame(['2026-10-21 09:00'], $this->times($response->json()));
    }

    public function test_barber_without_the_key_gets_only_own_today_agenda(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner);
        [, $otherStaffId] = $this->barberStaff($owner);
        $this->bookingRequest($owner, '2026-10-19', '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Completed, attributes: ['staff_id' => $barberStaffId]);
        $this->bookingRequest($owner, '2026-10-19', '11:00', BookingStatus::Cancelled, attributes: ['staff_id' => $barberStaffId]);
        $this->bookingRequest($owner, '2026-10-19', '09:30', BookingStatus::Confirmed, attributes: ['staff_id' => $otherStaffId]);
        $this->bookingRequest($owner, '2026-10-19', '10:30', BookingStatus::Completed);
        $this->bookingRequest($owner, '2026-10-19', '11:30', BookingStatus::Cancelled, attributes: ['staff_id' => $otherStaffId]);
        $this->actingAsUser($barber);

        // Act
        $response = $this->getJson('/api/schedule/today');

        // Assert
        $response->assertOk();
        $this->assertSame(
            ['2026-10-19 09:00', '2026-10-19 10:00', '2026-10-19 11:00'],
            $this->times($response->json()),
        );
    }

    public function test_barber_with_the_key_gets_the_whole_unit_requests(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        $this->bookingRequest($owner, '2026-10-20', '16:00');
        $this->bookingRequest($owner, '2026-10-20', '09:00', attributes: ['staff_id' => $barberStaffId]);
        $this->bookingRequest($owner, '2026-10-22', '10:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $this->actingAsUser($barber);

        // Act
        $pending = $this->getJson('/api/schedule/requests?status=pending');
        $confirmed = $this->getJson('/api/schedule/requests?status=confirmed');

        // Assert
        $this->assertSame(['2026-10-20 09:00', '2026-10-20 16:00'], $this->times($pending->assertOk()->json()));
        $this->assertSame(['2026-10-21 10:00', '2026-10-22 10:00'], $this->times($confirmed->assertOk()->json()));
    }

    public function test_barber_with_the_key_gets_the_whole_unit_today_agenda(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        $this->bookingRequest($owner, '2026-10-19', '11:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-19', '09:00', BookingStatus::Completed, attributes: ['staff_id' => $barberStaffId]);
        $this->actingAsUser($barber);

        // Act
        $response = $this->getJson('/api/schedule/today');

        // Assert
        $response->assertOk();
        $this->assertSame(['2026-10-19 09:00', '2026-10-19 11:00'], $this->times($response->json()));
    }

    public function test_owner_gets_every_professional_of_the_unit(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $barberStaffId] = $this->barberStaff($owner);
        $this->bookingRequest($owner, '2026-10-20', '10:00');
        $this->bookingRequest($owner, '2026-10-20', '11:00', attributes: ['staff_id' => $barberStaffId]);
        $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-21', '11:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $this->bookingRequest($owner, '2026-10-19', '09:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $this->actingAsOwner($owner);

        // Act
        $pending = $this->getJson('/api/schedule/requests?status=pending');
        $confirmed = $this->getJson('/api/schedule/requests?status=confirmed');
        $today = $this->getJson('/api/schedule/today');

        // Assert
        $this->assertCount(2, $pending->assertOk()->json());
        $this->assertCount(4, $confirmed->assertOk()->json());
        $this->assertCount(2, $today->assertOk()->json());
    }

    public function test_barber_without_a_staff_record_in_the_unit_gets_an_empty_list(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, '2026-10-20', '10:00');
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed);
        $barber = User::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'organization_id' => $owner->organization_id,
            'role' => UserRole::Barber,
        ]);
        $this->actingAsUser($barber);

        // Act
        $requests = $this->getJson('/api/schedule/requests?status=pending');
        $today = $this->getJson('/api/schedule/today');

        // Assert
        $requests->assertOk()->assertExactJson([]);
        $today->assertOk()->assertExactJson([]);
    }

    public function test_barber_with_a_staff_record_in_another_unit_gets_an_empty_list(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, '2026-10-20', '10:00');
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed);
        $otherOwner = $this->barbershop('outra');
        $barber = User::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'organization_id' => $owner->organization_id,
            'role' => UserRole::Barber,
        ]);
        // The key is on: without the tenant check this staff would widen to the whole current unit.
        app(CurrentTenant::class)->run($otherOwner->tenant_id, function () use ($barber): void {
            $staff = Staff::query()->create(['user_id' => $barber->id, 'name' => 'Elsewhere', 'active' => true]);
            StaffPermission::query()->create([
                'staff_id' => $staff->id,
                'see_prices' => false,
                'see_own_commission' => false,
                'see_unit_agenda' => true,
            ]);
        });
        $this->actingAsUser($barber);

        // Act
        $requests = $this->getJson('/api/schedule/requests?status=pending');
        $today = $this->getJson('/api/schedule/today');

        // Assert
        $requests->assertOk()->assertExactJson([]);
        $today->assertOk()->assertExactJson([]);
    }

    public function test_the_client_cannot_widen_the_scope_by_query_string(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner);
        [, $colleagueId] = $this->barberStaff($owner);
        $this->bookingRequest($owner, '2026-10-20', '10:00', attributes: ['staff_id' => $colleagueId]);
        $this->bookingRequest($owner, '2026-10-20', '11:00', attributes: ['staff_id' => $barberStaffId]);
        $this->bookingRequest($owner, '2026-10-19', '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $colleagueId]);
        $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $this->actingAsUser($barber);

        // Act
        $byStaff = $this->getJson("/api/schedule/requests?status=pending&staff_id={$colleagueId}");
        $byFlag = $this->getJson('/api/schedule/requests?status=pending&see_unit_agenda=1');
        $todayByStaff = $this->getJson("/api/schedule/today?staff_id={$colleagueId}");
        $todayByFlag = $this->getJson('/api/schedule/today?see_unit_agenda=1');

        // Assert
        $this->assertSame(['2026-10-20 11:00'], $this->times($byStaff->assertOk()->json()));
        $this->assertSame(['2026-10-20 11:00'], $this->times($byFlag->assertOk()->json()));
        $this->assertSame(['2026-10-19 10:00'], $this->times($todayByStaff->assertOk()->json()));
        $this->assertSame(['2026-10-19 10:00'], $this->times($todayByFlag->assertOk()->json()));
    }

    public function test_the_key_never_opens_another_unit_or_tenant(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        $this->bookingRequest($owner, '2026-10-20', '09:00', attributes: ['staff_id' => $barberStaffId]);
        $this->bookingRequest($owner, '2026-10-19', '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $branch = Tenant::factory()->create(['organization_id' => $owner->organization_id, 'slug' => 'filial']);
        app(CurrentTenant::class)->run($branch->id, fn () => app(CreateDefaultSettings::class)->handle(new DefaultSettingsData));
        $branchOwner = User::factory()->create(['tenant_id' => $branch->id, 'organization_id' => $owner->organization_id]);
        app(CreateOwnerStaff::class)->handle(new NewOwnerStaffData(tenant_id: $branch->id, user_id: $branchOwner->id, name: $branchOwner->name));
        $otherShop = $this->barbershop('navalha');
        foreach ([$branchOwner, $otherShop] as $foreign) {
            $this->bookingRequest($foreign, '2026-10-20', '14:00');
            $this->bookingRequest($foreign, '2026-10-21', '14:00', BookingStatus::Confirmed);
            $this->bookingRequest($foreign, '2026-10-19', '14:00', BookingStatus::Confirmed);
        }
        $this->actingAsUser($barber);

        // Act
        $pending = $this->getJson('/api/schedule/requests?status=pending');
        $confirmed = $this->getJson('/api/schedule/requests?status=confirmed');
        $today = $this->getJson('/api/schedule/today');

        // Assert
        $this->assertSame(['2026-10-20 09:00'], $this->times($pending->assertOk()->json()));
        $this->assertSame(['2026-10-19 09:00'], $this->times($confirmed->assertOk()->json()));
        $this->assertSame(['2026-10-19 09:00'], $this->times($today->assertOk()->json()));
    }

    public function test_turning_the_key_on_and_off_changes_the_next_response(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner);
        $this->bookingRequest($owner, '2026-10-20', '10:00');
        $this->bookingRequest($owner, '2026-10-20', '11:00', attributes: ['staff_id' => $barberStaffId]);
        $permissions = fn (bool $key): array => ['see_prices' => false, 'see_own_commission' => false, 'see_unit_agenda' => $key];

        // Act
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$barberStaffId}/permissions", $permissions(true))->assertOk();
        $this->actingAsUser($barber);
        $withKey = $this->getJson('/api/schedule/requests?status=pending');
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$barberStaffId}/permissions", $permissions(false))->assertOk();
        $this->actingAsUser($barber);
        $withoutKey = $this->getJson('/api/schedule/requests?status=pending');

        // Assert
        $this->assertSame(['2026-10-20 10:00', '2026-10-20 11:00'], $this->times($withKey->assertOk()->json()));
        $this->assertSame(['2026-10-20 11:00'], $this->times($withoutKey->assertOk()->json()));
    }

    public function test_requests_require_a_session(): void
    {
        // Act
        $response = $this->getJson('/api/schedule/requests');

        // Assert
        $response->assertUnauthorized();
    }
}

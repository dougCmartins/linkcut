<?php

declare(strict_types=1);

namespace Domain\Orchestrator\ServiceStaff\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Service;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Team\Models\StaffService;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

final class ServiceStaffTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_owner_lists_active_barbers_with_their_services(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $ana = $this->activeBarber($owner, 'Ana');
        $this->inactiveBarber($owner, 'Inativo');
        $corte = $this->serviceId($owner, 'Corte');
        $barba = $this->serviceId($owner, 'Barba');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/team/service-staff');

        // Assert
        $response->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.staff_id', $rafael)
            ->assertJsonPath('0.service_ids', [$corte, $barba])
            ->assertJsonPath('1.staff_id', $ana)
            ->assertJsonPath('1.name', 'Ana')
            ->assertJsonPath('1.service_ids', [$corte, $barba]);
    }

    public function test_owner_sets_who_does_a_service(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $ana = $this->activeBarber($owner, 'Ana');
        $vip = $this->serviceFor($owner, 'Corte VIP com Rafael', [$rafael, $ana]);
        $corte = $this->serviceId($owner, 'Corte');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->putJson("/api/team/service-staff/{$vip}", ['staff_ids' => [$rafael]]);

        // Assert
        $response->assertOk()->assertExactJson(['service_id' => $vip, 'staff_ids' => [$rafael]]);
        $this->assertSame([$rafael], $this->staffOf($owner, $vip));
        $this->assertContains($corte, $this->servicesOf($owner, $ana));
        $this->assertNotContains($vip, $this->servicesOf($owner, $ana));
    }

    public function test_public_staff_reflects_the_change_at_once(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $ana = $this->activeBarber($owner, 'Ana');
        $vip = $this->serviceFor($owner, 'Corte VIP com Rafael', [$rafael, $ana]);
        $this->getJson("/api/public/rafael/staff?service_ids[]={$vip}")->assertOk()->assertJsonCount(2);
        $this->actingAsOwner($owner);

        // Act
        $this->putJson("/api/team/service-staff/{$vip}", ['staff_ids' => [$rafael]])->assertOk();
        $response = $this->getJson("/api/public/rafael/staff?service_ids[]={$vip}");

        // Assert
        $response->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $rafael);
    }

    public function test_empty_list_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $ana = $this->activeBarber($owner, 'Ana');
        $corte = $this->serviceId($owner, 'Corte');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->putJson("/api/team/service-staff/{$corte}", ['staff_ids' => []]);

        // Assert
        $response->assertStatus(422)->assertJsonValidationErrors(['staff_ids']);
        $this->assertSame([$rafael, $ana], $this->staffOf($owner, $corte));
    }

    public function test_it_never_leaves_an_active_barber_without_services(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $ana = $this->activeBarber($owner, 'Ana');
        $vip = $this->serviceFor($owner, 'Corte VIP com Rafael', [$ana]);
        $this->onlyServices($owner, $ana, [$vip]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->putJson("/api/team/service-staff/{$vip}", ['staff_ids' => [$rafael]]);

        // Assert
        $response->assertStatus(422)->assertJsonValidationErrors(['staff_ids']);
        $this->assertSame([$ana], $this->staffOf($owner, $vip));
    }

    public function test_saving_twice_is_idempotent_and_keeps_inactive_barbers(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $ana = $this->activeBarber($owner, 'Ana');
        $gone = $this->inactiveBarber($owner, 'Inativo');
        $vip = $this->serviceFor($owner, 'Corte VIP com Rafael', [$rafael, $ana, $gone]);
        $this->actingAsOwner($owner);

        // Act
        $this->putJson("/api/team/service-staff/{$vip}", ['staff_ids' => [$rafael]])->assertOk();
        $this->putJson("/api/team/service-staff/{$vip}", ['staff_ids' => [$rafael]])->assertOk();

        // Assert
        $this->assertSame([$rafael, $gone], $this->staffOf($owner, $vip));
        $this->assertSame(1, $this->countLinks($owner, $rafael, $vip));
        $this->assertNotEmpty($this->servicesOf($owner, $gone));
    }

    public function test_other_tenant_staff_and_service_are_not_found(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $other = $this->barbershop('outra');
        $otherStaff = $this->ownerStaffId($other);
        $otherService = $this->serviceId($other, 'Corte');
        $mine = $this->serviceId($owner, 'Corte');
        $before = $this->servicesOf($other, $otherStaff);
        $this->actingAsOwner($owner);

        // Act
        $foreignStaff = $this->putJson("/api/team/service-staff/{$mine}", ['staff_ids' => [$rafael, $otherStaff]]);
        $foreignService = $this->putJson("/api/team/service-staff/{$otherService}", ['staff_ids' => [$rafael]]);
        $list = $this->getJson('/api/team/service-staff');

        // Assert
        $foreignStaff->assertStatus(404)->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $foreignService->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND');
        $list->assertOk()->assertJsonCount(1)->assertJsonPath('0.staff_id', $rafael);
        $this->assertSame($before, $this->servicesOf($other, $otherStaff));
        $this->assertSame([$otherStaff], $this->staffOf($other, $otherService));
    }

    public function test_inactive_barber_of_the_unit_is_not_found(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $gone = $this->inactiveBarber($owner, 'Inativo');
        $corte = $this->serviceId($owner, 'Corte');
        $before = $this->staffOf($owner, $corte);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->putJson("/api/team/service-staff/{$corte}", ['staff_ids' => [$rafael, $gone]]);

        // Assert
        $response->assertStatus(404)->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertSame($before, $this->staffOf($owner, $corte));
    }

    public function test_active_barber_with_no_links_left_out_of_the_list_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $ana = $this->activeBarber($owner, 'Ana');
        $this->onlyServices($owner, $ana, []);
        $vip = $this->serviceFor($owner, 'Corte VIP com Rafael', [$rafael]);
        $before = $this->servicesOf($owner, $rafael);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->putJson("/api/team/service-staff/{$vip}", ['staff_ids' => [$rafael]]);

        // Assert
        $response->assertStatus(422)->assertJsonValidationErrors(['staff_ids']);
        $this->assertSame([], $this->servicesOf($owner, $ana));
        $this->assertSame($before, $this->servicesOf($owner, $rafael));
    }

    public function test_non_owner_is_rejected(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $corte = $this->serviceId($owner, 'Corte');
        $this->app['auth']->forgetGuards();
        Passport::actingAs($barber);

        // Act
        $list = $this->getJson('/api/team/service-staff');
        $update = $this->putJson("/api/team/service-staff/{$corte}", ['staff_ids' => [$staffId]]);

        // Assert
        $list->assertStatus(403)->assertJsonPath('code', 'OWNER_REQUIRED');
        $update->assertStatus(403)->assertJsonPath('code', 'OWNER_REQUIRED');
    }

    private function activeBarber(User $owner, string $name): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner, $name): int {
            $staff = Staff::query()->create(['user_id' => null, 'name' => $name, 'active' => true]);
            StaffPermission::query()->create(['staff_id' => $staff->id]);
            SeedStaffSchedule::forStaff($owner->tenant_id, $staff->id);

            return (int) $staff->id;
        });
    }

    private function inactiveBarber(User $owner, string $name): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner, $name): int {
            $staff = Staff::query()->create(['user_id' => null, 'name' => $name, 'active' => false]);
            SeedStaffSchedule::forStaff($owner->tenant_id, $staff->id);

            return (int) $staff->id;
        });
    }

    /** @param list<int> $staffIds a service done only by these (every other link of it is removed) */
    private function serviceFor(User $owner, string $name, array $staffIds): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function () use ($name, $staffIds): int {
            $service = Service::query()->create([
                'name' => $name, 'duration_minutes' => 45, 'price_in_cents' => 8000, 'cost_in_cents' => 0, 'position' => 99,
            ]);
            foreach ($staffIds as $staffId) {
                StaffService::query()->create(['staff_id' => $staffId, 'service_id' => $service->id]);
            }

            return (int) $service->id;
        });
    }

    /** @param list<int> $serviceIds */
    private function onlyServices(User $owner, int $staffId, array $serviceIds): void
    {
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffService::query()
            ->where('staff_id', $staffId)->whereNotIn('service_id', $serviceIds)->delete());
    }

    /** @return list<int> */
    private function staffOf(User $owner, int $serviceId): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => StaffService::query()
            ->where('service_id', $serviceId)->orderBy('staff_id')->pluck('staff_id')->map(fn ($id): int => (int) $id)->all());
    }

    /** @return list<int> */
    private function servicesOf(User $owner, int $staffId): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => StaffService::query()
            ->where('staff_id', $staffId)->orderBy('service_id')->pluck('service_id')->map(fn ($id): int => (int) $id)->all());
    }

    private function countLinks(User $owner, int $staffId, int $serviceId): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => StaffService::query()
            ->where('staff_id', $staffId)->where('service_id', $serviceId)->count());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Team\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Service;
use Domain\Team\Actions\CreateStaffInvite;
use Domain\Team\Data\CreateStaffInviteData;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffService;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NewStaffServicesTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_new_barber_skips_exclusive_services(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $vip = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($rafael, $owner): int {
            $service = Service::query()->create([
                'name' => 'Corte VIP com Rafael',
                'duration_minutes' => 45,
                'price_in_cents' => 8000,
                'cost_in_cents' => 0,
                'position' => 99,
            ]);
            StaffService::query()->create(['staff_id' => $rafael, 'service_id' => $service->id]);
            $ana = Staff::query()->create(['user_id' => null, 'name' => 'Ana', 'active' => true]);
            SeedStaffSchedule::forStaff($owner->tenant_id, $ana->id);
            StaffService::query()->where('staff_id', $ana->id)->where('service_id', $service->id)->delete();

            return (int) $service->id;
        });

        // Act
        $created = app(CurrentTenant::class)->run($owner->tenant_id, fn () => app(CreateStaffInvite::class)->handle(
            new CreateStaffInviteData(name: 'Novo', email: 'novo@example.com', created_by: $owner->id),
        ));

        // Assert
        $linked = app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => StaffService::query()
            ->where('staff_id', $created->staff->id)->pluck('service_id')->map(fn ($id): int => (int) $id)->all());
        $this->assertContains($this->serviceId($owner, 'Corte'), $linked);
        $this->assertNotContains($vip, $linked);
    }

    public function test_first_barber_gets_every_service(): void
    {
        // Arrange
        $owner = $this->barbershop();

        // Act
        $staffId = $this->ownerStaffId($owner);

        // Assert
        $serviceIds = app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => Service::query()->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all());
        $linked = app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => StaffService::query()
            ->where('staff_id', $staffId)->orderBy('service_id')->pluck('service_id')->map(fn ($id): int => (int) $id)->all());
        $this->assertNotEmpty($serviceIds);
        $this->assertSame($serviceIds, $linked);
    }

    public function test_barber_of_another_tenant_does_not_change_the_links_of_a_new_barber(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('outra');
        $rafael = $this->ownerStaffId($owner);
        $vip = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner, $rafael): int {
            $service = Service::query()->create([
                'name' => 'Corte VIP com Rafael',
                'duration_minutes' => 45,
                'price_in_cents' => 8000,
                'cost_in_cents' => 0,
                'position' => 99,
            ]);
            StaffService::query()->create(['staff_id' => $rafael, 'service_id' => $service->id]);
            $ana = Staff::query()->create(['user_id' => null, 'name' => 'Ana', 'active' => true]);
            SeedStaffSchedule::forStaff($owner->tenant_id, $ana->id);
            StaffService::query()->where('staff_id', $ana->id)->where('service_id', $service->id)->delete();

            return (int) $service->id;
        });
        $new = app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => (int) Staff::query()->create(['user_id' => null, 'name' => 'Novo', 'active' => true])->id);

        // Act
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $new));

        // Assert
        $linked = $this->linkedIds($owner, $new);
        $this->assertNotContains($vip, $linked);
        $this->assertContains($this->serviceId($owner, 'Corte'), $linked);
        $this->assertContains($this->serviceId($owner, 'Barba'), $linked);
        $this->assertNotEmpty($this->linkedIds($other, $this->ownerStaffId($other)));
    }

    public function test_new_barber_gets_every_service_when_the_others_share_none(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $rafael = $this->ownerStaffId($owner);
        $corte = $this->serviceId($owner, 'Corte');
        $barba = $this->serviceId($owner, 'Barba');
        $ana = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner, $rafael, $corte, $barba): int {
            $ana = Staff::query()->create(['user_id' => null, 'name' => 'Ana', 'active' => true]);
            SeedStaffSchedule::forStaff($owner->tenant_id, $ana->id);
            StaffService::query()->where('staff_id', $rafael)->where('service_id', $corte)->delete();
            StaffService::query()->where('staff_id', $ana->id)->where('service_id', $barba)->delete();

            return (int) $ana->id;
        });
        $new = app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => (int) Staff::query()->create(['user_id' => null, 'name' => 'Novo', 'active' => true])->id);

        // Act
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $new));

        // Assert
        $this->assertNotSame($ana, $new);
        $this->assertSame($this->tenantServiceIds($owner), $this->linkedIds($owner, $new));
    }

    /** @return list<int> */
    private function tenantServiceIds(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => Service::query()->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all());
    }

    /** @return list<int> */
    private function linkedIds(User $owner, int $staffId): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => StaffService::query()
            ->where('staff_id', $staffId)->orderBy('service_id')->pluck('service_id')->map(fn ($id): int => (int) $id)->all());
    }
}

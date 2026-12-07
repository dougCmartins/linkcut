<?php

declare(strict_types=1);

namespace Domain\Schedule\Tests\Concerns;

use Carbon\CarbonImmutable;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Settings\Models\ProfileSettings;
use Domain\Settings\Models\Service;
use Domain\Team\Actions\CreateOwnerStaff;
use Domain\Team\Data\NewOwnerStaffData;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Laravel\Passport\Passport;

/**
 * A barbershop with the default settings: Corte 45 min (R$ 50, cost R$ 6), Barba 30 min (R$ 40, cost R$ 4),
 * Sun closed, Mon–Fri 09–19, Sat 09–14, every 30 min, 7-day window, address in São Paulo.
 * "Now" is Monday 2026-10-19 08:00 local. Owner staff + hours/services are seeded (P4).
 */
trait ScheduleFixtures
{
    /** Rua Augusta, 1500 – São Paulo (the point used to measure the clients' distance). */
    protected const SHOP_ADDRESS = [
        'address_zip_code' => '01304001',
        'address_street' => 'Rua Augusta',
        'address_number' => '1500',
        'address_district' => 'Consolação',
        'address_city' => 'São Paulo',
        'address_state' => 'SP',
        'latitude' => -23.5578,
        'longitude' => -46.6609,
    ];

    protected function freezeMondayMorning(string $time = '08:00'): void
    {
        $this->travelTo(CarbonImmutable::parse("2026-10-19 {$time}", 'America/Sao_Paulo'));
    }

    protected function barbershop(string $slug = 'rafael'): User
    {
        $tenant = Tenant::factory()->create(['slug' => $slug]);
        app(CurrentTenant::class)->run($tenant->id, function (): void {
            app(CreateDefaultSettings::class)->handle(new DefaultSettingsData);
            ProfileSettings::query()->firstOrFail()->update(self::SHOP_ADDRESS);
        });

        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        Organization::query()->whereKey($tenant->organization_id)->update(['owner_user_id' => $owner->id]);
        app(CreateOwnerStaff::class)->handle(new NewOwnerStaffData(
            tenant_id: $tenant->id,
            user_id: $owner->id,
            name: $owner->name,
        ));

        return $owner;
    }

    /**
     * A barber on the owner's unit.
     *
     * @return array{0: User, 1: int} the barber user and their staff id
     */
    protected function barberStaff(User $owner, bool $seeUnitAgenda = false): array
    {
        $barber = User::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'organization_id' => $owner->organization_id,
            'role' => UserRole::Barber,
            'name' => 'Barber',
            'email' => 'barber'.uniqid().'@example.com',
        ]);
        $staffId = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($barber, $seeUnitAgenda): int {
            $staff = Staff::query()->create([
                'user_id' => $barber->id,
                'name' => $barber->name,
                'active' => true,
            ]);
            StaffPermission::query()->create([
                'staff_id' => $staff->id,
                'see_prices' => false,
                'see_own_commission' => false,
                'see_unit_agenda' => $seeUnitAgenda,
            ]);

            return (int) $staff->id;
        });

        return [$barber, $staffId];
    }

    protected function actingAsOwner(User $owner): void
    {
        $this->app['auth']->forgetGuards();
        Passport::actingAs($owner);
    }

    protected function ownerStaffId(User $owner): int
    {
        return (int) app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn () => Staff::query()->where('user_id', $owner->id)->value('id'),
        );
    }

    /** Service id by name ("Corte" or "Barba"). */
    protected function serviceId(User $owner, string $name): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn () => Service::query()->where('name', $name)->value('id'));
    }

    /** @param array<string, mixed> $attributes e.g. client_id, client_email, staff_id */
    protected function bookingRequest(User $owner, string $date, string $startsAt, BookingStatus $status = BookingStatus::Pending, string $service = 'Corte', array $attributes = []): BookingRequest
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner, $date, $startsAt, $status, $service, $attributes): BookingRequest {
            $duration = $service === 'Corte' ? 45 : 30;

            return BookingRequest::query()->create([
                'staff_id' => $attributes['staff_id'] ?? $this->ownerStaffId($owner),
                'client_name' => 'Ana Souza',
                'client_whatsapp' => '11912345678',
                'service_id' => $this->serviceId($owner, $service),
                'service_name' => $service,
                'duration_minutes' => $duration,
                'date' => $date,
                'starts_at' => $startsAt,
                'ends_at' => CarbonImmutable::createFromFormat('H:i', $startsAt)->addMinutes($duration)->format('H:i'),
                'status' => $status,
                ...$attributes,
            ]);
        });
    }
}

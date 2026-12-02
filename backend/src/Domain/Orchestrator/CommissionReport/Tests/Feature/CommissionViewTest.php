<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CommissionReport\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** What a barber sees of their own commission is the owner's choice: nothing, only the final value, or everything (30/11). */
final class CommissionViewTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    /** A barber (without "see prices") with one appointment done: 50% with a R$ 5 material discount before. */
    private function barberWithCommission(): array
    {
        $owner = $this->barbershop();
        $barber = User::factory()->create(['tenant_id' => $owner->tenant_id, 'role' => UserRole::Barber]);
        $staff = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($barber): Staff {
            $staff = Staff::query()->create(['user_id' => $barber->id, 'name' => 'João', 'active' => true]);
            StaffPermission::query()->create(['staff_id' => $staff->id]);

            return $staff;
        });
        $this->actingAsOwner($owner);
        $this->postJson('/api/finance/commission/rules', ['service_id' => $this->serviceId($owner, 'Corte'), 'staff_id' => null, 'percent' => 500, 'starts_on' => '2026-01-01'])->assertSuccessful();
        $this->postJson('/api/finance/commission/adjustments', [
            'staff_id' => null, 'name' => 'Material', 'stage' => 'before', 'kind' => 'fixed', 'applies_to' => 'price',
            'value' => 500, 'active' => true, 'starts_on' => '2026-01-01',
        ])->assertSuccessful();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staff->id]);
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        return [$owner, $barber, $staff];
    }

    private function choose(User $owner, Staff $staff, string $view): void
    {
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staff->id}/permissions", [
            'see_prices' => false, 'see_own_commission' => $view !== 'none', 'see_unit_agenda' => false, 'commission_view' => $view,
        ])->assertSuccessful()->assertJsonPath('permissions.commission_view', $view);
    }

    private function reportAs(User $barber): array
    {
        $this->app['auth']->forgetGuards();
        Passport::actingAs($barber);

        return [$this->getJson('/api/finance/commission/report?from=2026-10-01&to=2026-10-31'), $barber];
    }

    public function test_only_the_final_value_hides_the_base_and_every_discount(): void
    {
        // Arrange
        [$owner, $barber, $staff] = $this->barberWithCommission();
        $this->choose($owner, $staff, 'final');

        // Act
        [$report] = $this->reportAs($barber);

        // Assert
        $report->assertOk()->assertJsonPath('entries.0.adjustments', []);
        $this->assertGreaterThan(0, (int) $report->json('entries.0.amount_in_cents'));
        $this->assertSame($report->json('entries.0.amount_in_cents'), $report->json('total_amount_in_cents'));
        $this->assertNull($report->json('entries.0.base_in_cents'));
        $this->assertStringNotContainsString('Material', (string) $report->getContent());
    }

    public function test_everything_shows_the_base_and_each_discount_with_its_value(): void
    {
        // Arrange
        [$owner, $barber, $staff] = $this->barberWithCommission();
        $this->choose($owner, $staff, 'full');

        // Act
        [$report] = $this->reportAs($barber);

        // Assert
        $report->assertOk()->assertJsonPath('entries.0.adjustments.0.name', 'Material');
        $this->assertSame(500, $report->json('entries.0.adjustments.0.amount_in_cents'));
        $this->assertGreaterThan(0, (int) $report->json('entries.0.base_in_cents'));
    }

    public function test_the_owner_export_carries_the_brand_and_every_commission_record(): void
    {
        // Arrange
        [$owner, , $staff] = $this->barberWithCommission();
        $this->actingAsOwner($owner);

        // Act
        $export = $this->getJson('/api/account/export');

        // Assert
        $export->assertOk()
            ->assertJsonPath('organization.units.0.id', $owner->tenant_id)
            ->assertJsonCount(1, 'commission.rules')
            ->assertJsonPath('commission.adjustments.0.name', 'Material')
            ->assertJsonCount(1, 'commission.entries')
            ->assertJsonPath('commission.entries.0.staff_id', $staff->id)
            ->assertJsonCount(0, 'commission.closings');
    }

    public function test_nothing_refuses_the_report(): void
    {
        // Arrange
        [$owner, $barber, $staff] = $this->barberWithCommission();
        $this->choose($owner, $staff, 'none');

        // Act
        [$report] = $this->reportAs($barber);

        // Assert
        $report->assertForbidden();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffMove\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Service;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffPermission;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** Earnings per person and per unit after a move (docs/decisoes/0003 P4). */
final class EarningsAcrossUnitsTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
    }

    /** One appointment done at the unit by that staff row, with a 50% rule there. */
    private function earnAt(User $owner, int $unitId, int $staffId, string $time): void
    {
        $this->actingAsOwner($owner);
        $cut = app(CurrentTenant::class)->run($unitId, fn () => Service::query()->where('name', 'Corte')->firstOrFail());
        $this->postJson('/api/finance/commission/rules', ['service_id' => $cut->id, 'staff_id' => null, 'percent' => 500, 'starts_on' => '2026-01-01'], ['X-Unit' => (string) $unitId]);
        $booking = app(CurrentTenant::class)->run($unitId, fn () => BookingRequest::query()->create([
            'staff_id' => $staffId, 'client_name' => 'Ana Souza', 'client_whatsapp' => '11912345678', 'service_id' => $cut->id,
            'service_name' => 'Corte', 'duration_minutes' => 45, 'date' => '2026-10-19', 'starts_at' => $time,
            'ends_at' => CarbonImmutable::createFromFormat('H:i', $time)->addMinutes(45)->format('H:i'), 'status' => BookingStatus::Confirmed,
        ]));
        $this->postJson("/api/schedule/requests/{$booking->id}/complete", [], ['X-Unit' => (string) $unitId])->assertSuccessful();
    }

    /** A barber who earned at the main unit (A), then was transferred to the branch (B) and earned there too. */
    private function movedBarber(): array
    {
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [$barber, $staff] = $this->teamBarber($owner);
        $this->travelTo(CarbonImmutable::parse('2026-10-19 18:00', 'America/Sao_Paulo'));
        $this->earnAt($owner, $owner->tenant_id, $staff->id, '09:00');
        $this->move($staff->id, $branchId)->assertCreated();
        $toStaffId = (int) app(CurrentTenant::class)->run($branchId, fn () => Staff::query()->where('user_id', $barber->id)->value('id'));
        $this->earnAt($owner, $branchId, $toStaffId, '15:00');

        return [$owner, $branchId, $barber->fresh(), $toStaffId];
    }

    private function asBarber(User $barber): void
    {
        $this->app['auth']->forgetGuards();
        Passport::actingAs($barber);
    }

    public function test_the_barber_sees_what_they_earned_at_the_old_unit_until_it_closes_the_period(): void
    {
        // Arrange
        [$owner, , $barber] = $this->movedBarber();

        // Act
        $this->asBarber($barber);
        $before = $this->getJson('/api/finance/commission/previous-units');
        $this->actingAsOwner($owner);
        $this->postJson('/api/finance/commission/closings', ['from' => '2026-10-01', 'to' => '2026-10-31'])->assertSuccessful();
        $this->asBarber($barber);
        $after = $this->getJson('/api/finance/commission/previous-units');

        // Assert: their commission shows even without "see prices" (the value is theirs), and is gone after the closing
        $before->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.unit_id', $owner->tenant_id)
            ->assertJsonPath('0.unit_name', Tenant::query()->findOrFail($owner->tenant_id)->name)
            ->assertJsonCount(1, '0.entries');
        $this->assertGreaterThan(0, (int) $before->json('0.total_amount_in_cents'));
        $this->assertSame($before->json('0.total_amount_in_cents'), $before->json('0.entries.0.amount_in_cents'));
        $after->assertOk()->assertJsonCount(0);
    }

    public function test_without_see_own_commission_the_barber_sees_nothing_and_never_someone_elses(): void
    {
        // Arrange
        [$owner, , $barber, $toStaffId] = $this->movedBarber();
        [, $otherStaff] = $this->teamBarber($owner);
        $this->earnAt($owner, $owner->tenant_id, $otherStaff->id, '11:00');

        // Act
        $this->asBarber($barber);
        $own = $this->getJson('/api/finance/commission/previous-units');
        StaffPermission::query()->where('staff_id', $toStaffId)->update(['see_own_commission' => false]);
        $without = $this->getJson('/api/finance/commission/previous-units');

        // Assert
        $own->assertOk()->assertJsonCount(1, '0.entries');
        $without->assertForbidden();
    }

    public function test_the_brand_report_joins_a_persons_units_and_the_brand_total_stays_the_same(): void
    {
        // Arrange
        [$owner, $branchId] = $this->movedBarber();
        $this->actingAsOwner($owner);

        // Act
        $report = $this->getJson('/api/finance/brand/report?from=2026-10-01&to=2026-10-31');

        // Assert
        $report->assertOk();
        $person = collect($report->json('people'))->firstWhere('name', 'João Barbeiro');
        $this->assertNotNull($person);
        $this->assertCount(2, $person['units']);
        $this->assertSame(array_sum(array_column($person['units'], 'commission_in_cents')), $person['commission_in_cents']);
        $this->assertSame([$owner->tenant_id, $branchId], collect($person['units'])->pluck('unit_id')->sort()->values()->all());
        $byUnits = array_sum(array_map(fn (array $unit): int => $unit['totals']['commission_in_cents'], $report->json('units')));
        $this->assertSame($byUnits, $report->json('total.commission_in_cents'));
        $this->assertSame($byUnits, array_sum(array_column($report->json('people'), 'commission_in_cents')));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Sales\Tests\Feature;

use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Sales\Models\Tab;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_rows_survive_with_null_tab_id(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;

        app(CurrentTenant::class)->run($tenantId, function () use ($tenantId): void {
            $staffId = Staff::query()->create([
                'user_id' => User::factory()->create(['tenant_id' => $tenantId])->id,
                'name' => 'Barber',
                'active' => true,
            ])->id;

            RevenueEntry::query()->create([
                'booking_request_id' => 101,
                'date' => '2026-10-15',
                'time' => '10:00',
                'client_name' => 'Ana',
                'service_name' => 'Corte',
                'price_in_cents' => 5000,
                'cost_in_cents' => 600,
            ]);
            CommissionEntry::query()->create([
                'booking_request_id' => 101,
                'staff_id' => $staffId,
                'date' => '2026-10-15',
                'base_in_cents' => 5000,
                'percent' => 500,
                'adjustments_json' => [],
                'amount_in_cents' => 2500,
                'closing_id' => null,
            ]);
        });

        // Act
        $revenue = app(CurrentTenant::class)->run($tenantId, fn () => RevenueEntry::query()->first());
        $commission = app(CurrentTenant::class)->run($tenantId, fn () => CommissionEntry::query()->first());

        // Assert
        $this->assertNotNull($revenue);
        $this->assertNull($revenue->tab_id);
        $this->assertSame(101, $revenue->booking_request_id);
        $this->assertSame(5000, $revenue->price_in_cents);
        $this->assertNotNull($commission);
        $this->assertNull($commission->tab_id);
        $this->assertSame(101, $commission->booking_request_id);
        $this->assertSame(2500, $commission->amount_in_cents);
    }

    public function test_commission_accepts_null_booking_and_keeps_unique_booking_key(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;

        app(CurrentTenant::class)->run($tenantId, function () use ($tenantId): void {
            $staffId = Staff::query()->create([
                'user_id' => User::factory()->create(['tenant_id' => $tenantId])->id,
                'name' => 'Barber',
                'active' => true,
            ])->id;

            $tab = Tab::query()->create([
                'booking_request_id' => null,
                'staff_id' => $staffId,
                'client_name' => null,
                'status' => 'open',
                'date' => '2026-12-07',
            ]);

            CommissionEntry::query()->create([
                'booking_request_id' => null,
                'tab_id' => $tab->id,
                'staff_id' => $staffId,
                'date' => '2026-12-07',
                'base_in_cents' => 3000,
                'percent' => 400,
                'adjustments_json' => [],
                'amount_in_cents' => 1200,
                'closing_id' => null,
            ]);

            CommissionEntry::query()->create([
                'booking_request_id' => 202,
                'staff_id' => $staffId,
                'date' => '2026-12-07',
                'base_in_cents' => 4000,
                'percent' => 400,
                'adjustments_json' => [],
                'amount_in_cents' => 1600,
                'closing_id' => null,
            ]);
        });

        // Act
        $nullBooking = app(CurrentTenant::class)->run(
            $tenantId,
            fn () => CommissionEntry::query()->whereNull('booking_request_id')->first(),
        );

        $duplicateThrown = false;
        try {
            app(CurrentTenant::class)->run($tenantId, function (): void {
                $staffId = (int) Staff::query()->value('id');
                CommissionEntry::query()->create([
                    'booking_request_id' => 202,
                    'staff_id' => $staffId,
                    'date' => '2026-12-07',
                    'base_in_cents' => 1,
                    'percent' => 1,
                    'adjustments_json' => [],
                    'amount_in_cents' => 1,
                    'closing_id' => null,
                ]);
            });
        } catch (QueryException) {
            $duplicateThrown = true;
        }

        // Assert
        $this->assertNotNull($nullBooking);
        $this->assertNull($nullBooking->booking_request_id);
        $this->assertNotNull($nullBooking->tab_id);
        $this->assertTrue($duplicateThrown);
    }
}

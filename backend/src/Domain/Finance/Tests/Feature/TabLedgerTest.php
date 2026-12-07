<?php

declare(strict_types=1);

namespace Domain\Finance\Tests\Feature;

use Domain\Finance\Actions\AssertAppointmentNotInClosedPeriod;
use Domain\Finance\Actions\CloseCommissionPeriod;
use Domain\Finance\Actions\ListCommissionReport;
use Domain\Finance\Actions\ListOpenCommissionEntries;
use Domain\Finance\Actions\RecordCommissionEntry;
use Domain\Finance\Actions\RecordServiceRevenue;
use Domain\Finance\Actions\RemoveCommissionEntry;
use Domain\Finance\Actions\RemoveServiceRevenue;
use Domain\Finance\Data\BookingRequestIdData;
use Domain\Finance\Data\CloseCommissionPeriodData;
use Domain\Finance\Data\CommissionReportData;
use Domain\Finance\Data\CommissionReportQueryData;
use Domain\Finance\Data\RecordCommissionData;
use Domain\Finance\Data\RecordRevenueData;
use Domain\Finance\Exceptions\PeriodClosedException;
use Domain\Finance\Models\CommissionClosing;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Sales\Models\Tab;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TabLedgerTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: int, 1: int, 2: int} tenantId, staffId, tabId */
    private function tenantStaffAndTab(): array
    {
        $owner = User::factory()->create();
        $tenantId = $owner->tenant_id;

        return app(CurrentTenant::class)->run($tenantId, function () use ($owner, $tenantId): array {
            $staffId = Staff::query()->create([
                'user_id' => $owner->id,
                'name' => $owner->name,
                'active' => true,
            ])->id;
            $tabId = Tab::query()->create([
                'booking_request_id' => null,
                'staff_id' => $staffId,
                'client_name' => 'Walk-in',
                'status' => 'open',
                'date' => '2026-12-07',
            ])->id;

            return [$tenantId, $staffId, $tabId];
        });
    }

    public function test_revenue_by_tab_id_is_idempotent(): void
    {
        // Arrange
        [$tenantId, , $tabId] = $this->tenantStaffAndTab();

        // Act
        $count = app(CurrentTenant::class)->run($tenantId, function () use ($tabId): int {
            $payload = new RecordRevenueData(
                booking_request_id: null,
                date: '2026-12-07',
                time: '11:00',
                client_name: 'Ana',
                service_name: 'Corte',
                price_in_cents: 5000,
                cost_in_cents: 600,
                tab_id: $tabId,
            );
            app(RecordServiceRevenue::class)->handle($payload);
            app(RecordServiceRevenue::class)->handle(new RecordRevenueData(
                booking_request_id: null,
                date: '2026-12-07',
                time: '11:00',
                client_name: 'Ana',
                service_name: 'Corte',
                price_in_cents: 7000,
                cost_in_cents: 600,
                tab_id: $tabId,
            ));

            return RevenueEntry::query()->where('tab_id', $tabId)->count();
        });

        // Assert
        $this->assertSame(1, $count);
        $price = app(CurrentTenant::class)->run(
            $tenantId,
            fn () => (int) RevenueEntry::query()->where('tab_id', $tabId)->value('price_in_cents'),
        );
        $this->assertSame(7000, $price);
    }

    public function test_legacy_booking_key_still_works(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;

        // Act
        $count = app(CurrentTenant::class)->run($tenantId, function (): int {
            $payload = new RecordRevenueData(
                booking_request_id: 55,
                date: '2026-12-07',
                time: '10:00',
                client_name: 'Ana',
                service_name: 'Corte',
                price_in_cents: 5000,
                cost_in_cents: 600,
            );
            app(RecordServiceRevenue::class)->handle($payload);
            app(RecordServiceRevenue::class)->handle($payload);

            return RevenueEntry::query()->where('booking_request_id', 55)->count();
        });

        // Assert
        $this->assertSame(1, $count);
    }

    public function test_remove_by_tab_id_only_touches_that_tab(): void
    {
        // Arrange
        [$tenantId, $staffId, $tabId] = $this->tenantStaffAndTab();
        $otherTabId = app(CurrentTenant::class)->run($tenantId, function () use ($staffId): int {
            return Tab::query()->create([
                'booking_request_id' => null,
                'staff_id' => $staffId,
                'client_name' => 'Other',
                'status' => 'open',
                'date' => '2026-12-07',
            ])->id;
        });

        app(CurrentTenant::class)->run($tenantId, function () use ($tabId, $otherTabId, $staffId): void {
            foreach ([$tabId, $otherTabId] as $id) {
                app(RecordServiceRevenue::class)->handle(new RecordRevenueData(
                    booking_request_id: null,
                    date: '2026-12-07',
                    time: '11:00',
                    client_name: 'Ana',
                    service_name: 'Corte',
                    price_in_cents: 5000,
                    cost_in_cents: 0,
                    tab_id: $id,
                ));
                app(RecordCommissionEntry::class)->handle(new RecordCommissionData(
                    booking_request_id: null,
                    staff_id: $staffId,
                    date: '2026-12-07',
                    price_in_cents: 5000,
                    cost_in_cents: 0,
                    service_lines: [['service_id' => 1, 'catalog_price_in_cents' => 5000]],
                    tab_id: $id,
                ));
            }

            // Act
            app(RemoveServiceRevenue::class)->handle(new BookingRequestIdData(tab_id: $tabId));
            app(RemoveCommissionEntry::class)->handle(new BookingRequestIdData(tab_id: $tabId));
        });

        // Assert
        [$revLeft, $comLeft, $otherRev, $otherCom] = app(CurrentTenant::class)->run($tenantId, function () use ($tabId, $otherTabId): array {
            return [
                RevenueEntry::query()->where('tab_id', $tabId)->count(),
                CommissionEntry::query()->where('tab_id', $tabId)->count(),
                RevenueEntry::query()->where('tab_id', $otherTabId)->count(),
                CommissionEntry::query()->where('tab_id', $otherTabId)->count(),
            ];
        });
        $this->assertSame(0, $revLeft);
        $this->assertSame(0, $comLeft);
        $this->assertSame(1, $otherRev);
        $this->assertSame(1, $otherCom);
    }

    public function test_closed_period_by_tab_id_is_refused(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);
        [$tenantId, $staffId, $tabId] = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner): array {
            $staffId = Staff::query()->create([
                'user_id' => $owner->id,
                'name' => $owner->name,
                'active' => true,
            ])->id;
            $tabId = Tab::query()->create([
                'booking_request_id' => null,
                'staff_id' => $staffId,
                'client_name' => 'Ana',
                'status' => 'open',
                'date' => '2026-12-07',
            ])->id;
            app(RecordCommissionEntry::class)->handle(new RecordCommissionData(
                booking_request_id: null,
                staff_id: $staffId,
                date: '2026-12-07',
                price_in_cents: 5000,
                cost_in_cents: 0,
                service_lines: [['service_id' => 1, 'catalog_price_in_cents' => 5000]],
                tab_id: $tabId,
            ));
            $closing = CommissionClosing::query()->create([
                'from' => '2026-12-01',
                'to' => '2026-12-31',
                'closed_at' => now(),
                'closed_by' => $owner->id,
                'reopened_at' => null,
            ]);
            CommissionEntry::query()->where('tab_id', $tabId)->update(['closing_id' => $closing->id]);

            return [$owner->tenant_id, $staffId, $tabId];
        });

        // Act & Assert
        $this->expectException(PeriodClosedException::class);
        app(CurrentTenant::class)->run($tenantId, function () use ($tabId): void {
            app(AssertAppointmentNotInClosedPeriod::class)->handle(0, '2026-12-07', $tabId);
        });
    }

    public function test_tab_commission_without_booking_enters_report_and_closing(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);
        [$tenantId, $staffId, $tabId, $bookingAmount] = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner): array {
            $staffId = Staff::query()->create([
                'user_id' => $owner->id,
                'name' => $owner->name,
                'active' => true,
            ])->id;
            $tabId = Tab::query()->create([
                'booking_request_id' => null,
                'staff_id' => $staffId,
                'client_name' => 'Ana',
                'status' => 'open',
                'date' => '2026-12-07',
            ])->id;

            $tabCommission = app(RecordCommissionEntry::class)->handle(new RecordCommissionData(
                booking_request_id: null,
                staff_id: $staffId,
                date: '2026-12-07',
                price_in_cents: 5000,
                cost_in_cents: 0,
                service_lines: [['service_id' => 1, 'catalog_price_in_cents' => 5000]],
                tab_id: $tabId,
            ));
            $bookingCommission = app(RecordCommissionEntry::class)->handle(new RecordCommissionData(
                booking_request_id: 77,
                staff_id: $staffId,
                date: '2026-12-07',
                price_in_cents: 5000,
                cost_in_cents: 0,
                service_lines: [['service_id' => 1, 'catalog_price_in_cents' => 5000]],
            ));

            return [$owner->tenant_id, $staffId, $tabId, $bookingCommission->amount_in_cents];
        });

        // Act
        $open = app(ListOpenCommissionEntries::class)->handle([$staffId]);
        $report = app(CurrentTenant::class)->run($tenantId, function (): CommissionReportData {
            return app(ListCommissionReport::class)->handle(new CommissionReportQueryData(
                from: '2026-12-01',
                to: '2026-12-31',
            ));
        });
        app(CurrentTenant::class)->run($tenantId, function (): void {
            app(CloseCommissionPeriod::class)->handle(new CloseCommissionPeriodData(
                from: '2026-12-01',
                to: '2026-12-31',
            ));
        });
        $closedTab = app(CurrentTenant::class)->run(
            $tenantId,
            fn () => CommissionEntry::query()->where('tab_id', $tabId)->value('closing_id'),
        );
        $closedBooking = app(CurrentTenant::class)->run(
            $tenantId,
            fn () => CommissionEntry::query()->where('booking_request_id', 77)->value('closing_id'),
        );

        // Assert
        $this->assertCount(2, $open);
        $this->assertSame([$bookingAmount, $bookingAmount], array_map(fn ($entry) => $entry->amount_in_cents, $open));
        $this->assertCount(2, $report->entries);
        $this->assertSame($bookingAmount * 2, $report->total_amount_in_cents);
        $this->assertNotNull($closedTab);
        $this->assertSame($closedTab, $closedBooking);
    }

    public function test_tab_ledger_is_isolated_by_tenant(): void
    {
        // Arrange
        [$tenantA, , $tabA] = $this->tenantStaffAndTab();
        [$tenantB, , $tabB] = $this->tenantStaffAndTab();

        app(CurrentTenant::class)->run($tenantA, function () use ($tabA): void {
            app(RecordServiceRevenue::class)->handle(new RecordRevenueData(
                booking_request_id: null,
                date: '2026-12-07',
                time: '11:00',
                client_name: 'A',
                service_name: 'Corte',
                price_in_cents: 1000,
                cost_in_cents: 0,
                tab_id: $tabA,
            ));
        });
        app(CurrentTenant::class)->run($tenantB, function () use ($tabB): void {
            app(RecordServiceRevenue::class)->handle(new RecordRevenueData(
                booking_request_id: null,
                date: '2026-12-07',
                time: '11:00',
                client_name: 'B',
                service_name: 'Corte',
                price_in_cents: 2000,
                cost_in_cents: 0,
                tab_id: $tabB,
            ));
        });

        // Act
        $seen = app(CurrentTenant::class)->run($tenantA, fn () => RevenueEntry::query()->pluck('client_name')->all());

        // Assert
        $this->assertSame(['A'], $seen);
    }
}

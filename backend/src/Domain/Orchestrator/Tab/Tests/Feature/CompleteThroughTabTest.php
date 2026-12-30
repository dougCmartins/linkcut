<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashSession;
use Domain\Catalog\Models\Product;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Orchestrator\Tab\Actions\AddTabItem;
use Domain\Orchestrator\Tab\Actions\CloseTab;
use Domain\Orchestrator\Tab\Actions\OpenTabForBooking;
use Domain\Orchestrator\Tab\Actions\RemoveTabItem;
use Domain\Orchestrator\Tab\Data\AddTabItemData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Schedule\Actions\ReassignBookingRequest;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\StaffService;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CompleteThroughTabTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_completion_creates_a_closed_tab_linked_to_ledger_rows(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $serviceIds = [$this->serviceId($owner, 'Corte'), $this->serviceId($owner, 'Barba')];
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed, attributes: [
            'service_ids' => $serviceIds, 'service_name' => 'Corte + Barba', 'price_in_cents' => 8000,
        ]);
        $this->actingAsOwner($owner);

        // Act
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        // Assert
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner, $booking, $serviceIds): void {
            $tab = Tab::query()->sole();
            $items = $tab->items()->orderBy('id')->get();
            $this->assertSame([$booking->id, TabStatus::Closed, $owner->id], [$tab->booking_request_id, $tab->status, $tab->closed_by]);
            $this->assertNotNull($tab->closed_at);
            $this->assertSame([8000, 8000], [$tab->subtotal_in_cents, $tab->total_in_cents]);
            $this->assertSame([TabItemKind::Service, TabItemKind::Service], $items->pluck('kind')->all());
            $this->assertSame($serviceIds, $items->pluck('ref_id')->all());
            $this->assertSame(['Corte', 'Barba'], $items->pluck('name')->all());
            foreach ([RevenueEntry::query()->sole(), CommissionEntry::query()->sole()] as $row) {
                $this->assertSame([$tab->id, $booking->id], [$row->tab_id, $row->booking_request_id]);
            }
        });
    }

    public function test_completing_twice_keeps_one_row_each(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        // Act
        $second = $this->postJson("/api/schedule/requests/{$booking->id}/complete");

        // Assert
        $second->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        $this->assertSame([1, 1, 1], $this->rowCounts($owner));
    }

    public function test_closing_a_closed_tab_returns_the_same_result(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        [$first, $second] = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($booking): array {
            $tab = app(OpenTabForBooking::class)->handle(new BookingRequestIdData(id: $booking->id));
            $closeTab = app(CloseTab::class);

            return [$closeTab->handle(new TabIdData(id: $tab->id)), $closeTab->handle(new TabIdData(id: $tab->id))];
        });

        // Assert
        $this->assertFalse($first->already_closed);
        $this->assertTrue($second->already_closed);
        $this->assertSame([5000, 600], [$first->revenue_in_cents, $first->cost_in_cents]);
        $this->assertSame([...$first->toArray(), 'already_closed' => true], $second->toArray());
        $this->assertSame([1, 1, 1], $this->rowCounts($owner));
    }

    public function test_team_barber_completes_only_own_appointment_of_today(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $colleague = $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed);
        $ownTomorrow = $this->bookingRequest($owner, '2026-10-20', '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
        $ownToday = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
        $this->actingAsOwner($barber);

        // Act
        $forbidden = $this->postJson("/api/schedule/requests/{$colleague->id}/complete");
        $tooEarly = $this->postJson("/api/schedule/requests/{$ownTomorrow->id}/complete");
        $countsAfterRefusals = $this->rowCounts($owner);
        $allowed = $this->postJson("/api/schedule/requests/{$ownToday->id}/complete");

        // Assert
        $forbidden->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $tooEarly->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        $this->assertSame([0, 0, 0], $countsAfterRefusals);
        $allowed->assertSuccessful();
        $this->assertSame([1, 1, 1], $this->rowCounts($owner));
    }

    public function test_tabs_and_ledger_rows_stay_in_the_booking_tenant(): void
    {
        // Arrange
        $owners = [$this->barbershop(), $this->barbershop('navalha')];
        $bookings = array_map(fn (User $owner) => $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed), $owners);

        // Act
        foreach ($owners as $index => $owner) {
            $this->actingAsOwner($owner);
            $this->postJson("/api/schedule/requests/{$bookings[$index]->id}/complete")->assertSuccessful();
        }

        // Assert
        $tabIds = [];
        foreach ($owners as $index => $owner) {
            $tabIds[] = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($bookings, $index): int {
                $tab = Tab::query()->sole();
                $this->assertSame($bookings[$index]->id, $tab->booking_request_id);
                $this->assertSame($tab->id, RevenueEntry::query()->sole()->tab_id);
                $this->assertSame($tab->id, CommissionEntry::query()->sole()->tab_id);

                return $tab->id;
            });
        }
        $this->expectException(TabNotFoundException::class);
        app(CurrentTenant::class)->run($owners[0]->tenant_id, fn () => app(CloseTab::class)->handle(new TabIdData(id: $tabIds[1])));
    }

    public function test_completion_reuses_the_open_tab_with_products(): void
    {
        // Arrange: "Corte" (R$ 50, 50% of commission) with a R$ 35 product added before concluding.
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $this->serviceId($owner, 'Corte'), 'staff_id' => null, 'percent' => 500, 'starts_on' => '2026-01-01',
        ])->assertSuccessful();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $tabId = $this->openTabWithProduct($owner, $booking->id);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/complete");

        // Assert
        $response->assertSuccessful()->assertJsonPath('price_in_cents', 8500)->assertJsonPath('cost_in_cents', 600);
        $this->assertSame([1, 1, 1], $this->rowCounts($owner));
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($tabId, $booking): void {
            $this->assertSame([$tabId, TabStatus::Closed], [Tab::query()->sole()->id, Tab::query()->sole()->status]);
            $revenue = RevenueEntry::query()->sole();
            $this->assertSame([$tabId, $booking->id, 8500], [$revenue->tab_id, $revenue->booking_request_id, $revenue->price_in_cents]);
            $commission = CommissionEntry::query()->sole();
            $this->assertSame([$tabId, 5000, 2500], [$commission->tab_id, $commission->base_in_cents, $commission->amount_in_cents]);
        });
    }

    public function test_reassigned_booking_pays_the_current_barber(): void
    {
        // Arrange: the tab is opened with the owner as the barber, then the appointment changes hands.
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $this->openTabWithProduct($owner, $booking->id);
        $staffBefore = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($booking, $staffId): ?int {
            app(ReassignBookingRequest::class)->handle(new BookingRequestIdData(id: $booking->id), $staffId);

            return Tab::query()->sole()->staff_id;
        });

        // Act
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        // Assert
        $this->assertSame($this->ownerStaffId($owner), $staffBefore);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($staffId): void {
            $this->assertSame($staffId, CommissionEntry::query()->sole()->staff_id);
            $this->assertSame($staffId, Tab::query()->sole()->staff_id);
        });
    }

    public function test_added_service_needs_the_current_barber_of_the_appointment_to_do_it(): void
    {
        // Arrange: opened with the owner, who does everything; now it is of a barber who only does "Corte".
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        [$corte, $barba] = [$this->serviceId($owner, 'Corte'), $this->serviceId($owner, 'Barba')];
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $tabId = (int) $this->postJson("/api/sales/tabs/from-booking/{$booking->id}")->assertSuccessful()->json('id');
        $byOwner = $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'service', 'ref_id' => $barba]);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($booking, $staffId, $corte): void {
            StaffService::query()->create(['staff_id' => $staffId, 'service_id' => $corte]);
            app(ReassignBookingRequest::class)->handle(new BookingRequestIdData(id: $booking->id), $staffId);
        });

        // Act
        $refused = $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'service', 'ref_id' => $barba]);
        $itemsAfterRefusal = app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => TabItem::query()->count());
        $accepted = $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'service', 'ref_id' => $corte]);

        // Assert
        $byOwner->assertSuccessful()->assertJsonCount(2, 'items');
        $refused->assertConflict()->assertJsonPath('code', 'STAFF_SERVICE_UNAVAILABLE');
        $this->assertSame(2, $itemsAfterRefusal);
        $accepted->assertSuccessful()->assertJsonCount(3, 'items');
    }

    public function test_team_barber_changes_items_only_on_own_appointment(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $own = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
        $colleague = $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $colleagueTabId = $this->openTabWithProduct($owner, $colleague->id);
        $this->actingAsOwner($barber);

        // Act
        $ownTabId = $this->openTabWithProduct($owner, $own->id);
        $refused = 0;
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($colleagueTabId, &$refused): void {
            $id = new TabIdData(id: $colleagueTabId);
            $item = Tab::query()->findOrFail($colleagueTabId)->items()->where('kind', TabItemKind::Product)->sole();
            $calls = [
                fn () => app(AddTabItem::class)->handle($id, new AddTabItemData(kind: TabItemKind::Product, ref_id: $item->ref_id)),
                fn () => app(RemoveTabItem::class)->handle($id, $item->id),
            ];
            foreach ($calls as $call) {
                try {
                    $call();
                } catch (TabNotFoundException) {
                    $refused++;
                }
            }
        });

        // Assert
        $this->assertSame(2, $refused);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($ownTabId, $colleagueTabId): void {
            foreach ([$ownTabId, $colleagueTabId] as $tabId) {
                $this->assertSame(2, Tab::query()->findOrFail($tabId)->items()->count());
            }
        });
    }

    /**
     * AC41: "Concluir" of one touch answers the same with the cash register open, closed or missing, and never reads
     * nor writes `cash_sessions` (ADR 0005, item 2). Each state runs on the same data and is rolled back, so even the
     * ids of the answer match.
     */
    public function test_completion_ignores_the_cashier(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $outcomes = [];
        foreach (['no session', 'open session', 'closed session'] as $state) {
            $outcomes[$state] = $this->completeWithCashier($owner, $booking->id, $state);
        }

        // Assert
        foreach ($outcomes as $state => $outcome) {
            $this->assertSame([], $outcome['cashier_statements'], "The completion touched cash_sessions with an {$state}.");
            $this->assertSame($outcome['sessions_before'], $outcome['sessions_after'], "The completion changed cash_sessions with an {$state}.");
            $this->assertSame($outcomes['no session']['response'], $outcome['response'], "The completion answered differently with an {$state}.");
        }
        $this->assertSame(5000, $outcomes['no session']['response']['price_in_cents']);
    }

    /**
     * Completes the appointment with the unit's cash register in one state and undoes everything, so the next state
     * starts from the same rows.
     *
     * @return array{response: array<string, mixed>, cashier_statements: list<string>, sessions_before: list<mixed>, sessions_after: list<mixed>}
     */
    private function completeWithCashier(User $owner, int $bookingId, string $state): array
    {
        DB::beginTransaction();
        try {
            app(CurrentTenant::class)->run($owner->tenant_id, function () use ($state): void {
                if ($state === 'open session') {
                    $this->cashSession('2026-10-19');
                }
                if ($state === 'closed session') {
                    $this->cashSession('2026-10-19', [
                        'status' => CashSessionStatus::Closed, 'open_guard' => null, 'closed_at' => now(), 'closed_by' => 1,
                        'expected_in_cents' => 0, 'counted_in_cents' => 0, 'difference_in_cents' => 0, 'carry_over_in_cents' => 0,
                    ]);
                }
            });
            $before = $this->sessionRows($owner);
            $statements = [];
            DB::listen(function (QueryExecuted $query) use (&$statements): void {
                $statements[] = $query->sql;
            });
            $response = $this->postJson("/api/schedule/requests/{$bookingId}/complete");
            DB::getEventDispatcher()?->forget(QueryExecuted::class);

            return [
                'response' => $response->assertSuccessful()->json(),
                // The table name whatever the quoting of the driver: "cash_sessions" on SQLite, `cash_sessions` on MySQL.
                'cashier_statements' => array_values(array_filter($statements, static fn (string $sql): bool => preg_match('/\\bcash_sessions\\b/', $sql) === 1)),
                'sessions_before' => $before,
                'sessions_after' => $this->sessionRows($owner),
            ];
        } finally {
            DB::rollBack();
        }
    }

    /** @return list<mixed> the cash sessions of the unit as they are recorded */
    private function sessionRows(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => CashSession::query()->orderBy('id')->get()->toArray());
    }

    /** The open tab of the appointment with a R$ 35 product added by the signed-in user. */
    private function openTabWithProduct(User $owner, int $bookingRequestId): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function () use ($bookingRequestId): int {
            $product = Product::query()->create(['name' => 'Pomada', 'price_in_cents' => 3500, 'is_active' => true, 'position' => 1]);
            $tab = app(OpenTabForBooking::class)->handle(new BookingRequestIdData(id: $bookingRequestId));
            app(AddTabItem::class)->handle(new TabIdData(id: $tab->id), new AddTabItemData(kind: TabItemKind::Product, ref_id: $product->id));

            return $tab->id;
        });
    }

    /** @return array{0: int, 1: int, 2: int} tabs, revenue rows, commission rows of the owner's unit */
    private function rowCounts(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            Tab::query()->count(), RevenueEntry::query()->count(), CommissionEntry::query()->count(),
        ]);
    }
}

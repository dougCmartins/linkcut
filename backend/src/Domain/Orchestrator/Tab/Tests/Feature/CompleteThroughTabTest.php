<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Actions\CloseTab;
use Domain\Orchestrator\Tab\Actions\OpenTabForBooking;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CompleteThroughTabTest extends TestCase
{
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

    /** @return array{0: int, 1: int, 2: int} tabs, revenue rows, commission rows of the owner's unit */
    private function rowCounts(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            Tab::query()->count(), RevenueEntry::query()->count(), CommissionEntry::query()->count(),
        ]);
    }
}

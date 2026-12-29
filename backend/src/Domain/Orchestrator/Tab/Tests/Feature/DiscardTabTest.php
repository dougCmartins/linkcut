<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Tests\Support\TabFixtures;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Throwing away an open tab, the only way out of one that can no longer be closed. */
final class DiscardTabTest extends TestCase
{
    use RefreshDatabase;
    use TabFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_owner_discards_an_open_tab(): void
    {
        // Arrange: a closed tab with its ledger rows must stay; the open walk-in and the open booking tab go.
        $owner = $this->barbershop();
        [$closedTab] = $this->openBookingTab($owner, startsAt: '10:00');
        $walkIn = $this->openWalkIn($owner);
        [$bookingTab, $booking] = $this->openBookingTab($owner);
        foreach ([$closedTab, $walkIn, $bookingTab] as $tabId) {
            $this->pay($tabId);
        }
        $this->postJson("/api/sales/tabs/{$closedTab}/close")->assertOk();
        $ledger = $this->ledger($owner);

        // Act
        $responses = array_map(fn (int $tabId) => $this->deleteJson("/api/sales/tabs/{$tabId}"), [$walkIn, $bookingTab]);

        // Assert
        foreach ($responses as $response) {
            $response->assertNoContent();
        }
        $this->getJson("/api/sales/tabs/{$walkIn}")->assertNotFound()->assertJsonPath('code', 'TAB_NOT_FOUND');
        $this->inUnit($owner, function () use ($closedTab, $booking): void {
            $this->assertSame([$closedTab], Tab::query()->pluck('id')->all());
            $this->assertSame([$closedTab], TabItem::query()->pluck('tab_id')->all());
            $this->assertSame([$closedTab], TabPayment::query()->pluck('tab_id')->all());
            $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        });
        $this->assertSame([1, 1], array_map('count', $ledger));
        $this->assertSame($ledger, $this->ledger($owner));
    }

    public function test_closed_tab_cannot_be_discarded(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$tabId] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);
        $this->pay($tabId);
        $closed = $this->postJson("/api/sales/tabs/{$tabId}/close")->assertOk()->json();
        $ledger = $this->ledger($owner);

        // Act
        $response = $this->deleteJson("/api/sales/tabs/{$tabId}");

        // Assert
        $response->assertConflict()->assertJsonPath('code', 'TAB_CLOSED');
        $this->assertSame($closed, $this->getJson("/api/sales/tabs/{$tabId}")->assertOk()->json());
        $this->assertSame($ledger, $this->ledger($owner));
    }

    public function test_team_barber_cannot_discard(): void
    {
        // Arrange: not even the tab of an own appointment.
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $tabIds = [$this->openBookingTab($owner, $staffId)[0], $this->openWalkIn($owner)];
        $this->actingAsOwner($barber);

        // Act
        $responses = array_map(fn (int $tabId) => $this->deleteJson("/api/sales/tabs/{$tabId}"), $tabIds);

        // Assert
        foreach ($responses as $response) {
            $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        }
        $this->assertSame([$tabIds, 2], $this->inUnit($owner, fn (): array => [Tab::query()->orderBy('id')->pluck('id')->all(), TabItem::query()->count()]));
    }

    public function test_discarded_booking_tab_is_created_again_on_complete(): void
    {
        // Arrange: the discarded tab had a product that must not come back.
        $owner = $this->barbershop();
        [$tabId, $booking] = $this->openBookingTab($owner);
        $productId = $this->productId($owner);
        $this->actingAsOwner($owner);
        $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'product', 'ref_id' => $productId])->assertSuccessful();
        $this->deleteJson("/api/sales/tabs/{$tabId}")->assertNoContent();

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/complete");

        // Assert
        $response->assertSuccessful();
        $this->inUnit($owner, function () use ($booking): void {
            $tab = Tab::query()->sole();
            $this->assertSame([$booking->id, 5000], [$tab->booking_request_id, $tab->total_in_cents]);
            $this->assertSame($tab->id, TabItem::query()->sole()->tab_id);
            $revenue = RevenueEntry::query()->sole();
            $this->assertSame([$tab->id, 5000], [$revenue->tab_id, $revenue->price_in_cents]);
            $this->assertSame($tab->id, CommissionEntry::query()->sole()->tab_id);
            $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);
        });
    }

    public function test_tab_of_a_cancelled_or_past_booking_cannot_close(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$cancelledTab, $cancelled] = $this->openBookingTab($owner, startsAt: '10:00');
        [$pastTab, $past] = $this->openBookingTab($owner);
        $this->inUnit($owner, function () use ($cancelled, $past): void {
            BookingRequest::query()->whereKey($cancelled->id)->update(['status' => BookingStatus::Cancelled]);
            BookingRequest::query()->whereKey($past->id)->update(['date' => '2026-10-18']);
        });
        $this->actingAsOwner($owner);
        $before = $this->tabRows($owner);

        // Act
        $closings = array_map(fn (int $tabId) => $this->postJson("/api/sales/tabs/{$tabId}/close"), [$cancelledTab, $pastTab]);
        $afterClosings = $this->tabRows($owner);
        $discards = array_map(fn (int $tabId) => $this->deleteJson("/api/sales/tabs/{$tabId}"), [$cancelledTab, $pastTab]);

        // Assert
        foreach ($closings as $closing) {
            $closing->assertConflict()->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        }
        $this->assertSame($before, $afterClosings);
        $this->assertSame([[], []], $this->ledger($owner));
        $this->assertSame([BookingStatus::Cancelled, BookingStatus::Confirmed], [$cancelled->fresh()->status, $past->fresh()->status]);
        foreach ($discards as $discard) {
            $discard->assertNoContent();
        }
    }

    private function pay(int $tabId): void
    {
        $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'pix', 'amount_in_cents' => 1000])->assertSuccessful();
    }

    /** @return array{0: array<int, mixed>, 1: array<int, mixed>} the revenue and the commission rows of the unit */
    private function ledger(User $owner): array
    {
        return $this->inUnit($owner, fn (): array => [
            RevenueEntry::query()->orderBy('id')->get()->toArray(),
            CommissionEntry::query()->orderBy('id')->get()->toArray(),
        ]);
    }

    /** @return array<int, mixed> */
    private function tabRows(User $owner): array
    {
        return $this->inUnit($owner, fn (): array => Tab::query()->orderBy('id')->get()->toArray());
    }
}

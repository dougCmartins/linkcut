<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Tests\Support\TabFixtures;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Schedule\Enums\BookingStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The tabs of a barbershop do not exist for another one, whatever the route. */
final class TabApiIsolationTest extends TestCase
{
    use RefreshDatabase;
    use TabFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    #[DataProvider('tabRoutes')]
    public function test_other_tenant_tab_is_not_found_on_every_endpoint(string $method, string $path, bool $closed = false): void
    {
        // Arrange: tenant B has a walk-in tab and the tab of an appointment; A sends a product of its own.
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $productId = $this->productId($owner);
        $tabIds = [$this->openWalkIn($other), $this->openBookingTab($other)[0]];
        if ($closed) {
            array_map(fn (int $tabId) => $this->postJson("/api/sales/tabs/{$tabId}/close")->assertOk(), $tabIds);
        }
        $itemIds = $this->inUnit($other, fn (): array => TabItem::query()->pluck('id', 'tab_id')->all());
        $before = $this->rows($other);
        $this->actingAsOwner($owner);

        // Act
        $responses = array_map(fn (int $tabId) => $this->json(
            $method,
            '/api/sales/tabs/'.strtr($path, ['{id}' => (string) $tabId, '{itemId}' => (string) $itemIds[$tabId]]),
            ['kind' => 'product', 'ref_id' => $productId],
        ), $tabIds);

        // Assert
        foreach ($responses as $response) {
            $response->assertNotFound()->assertJsonPath('code', 'TAB_NOT_FOUND');
        }
        $this->assertSame($before, $this->rows($other));
    }

    /** @return array<string, array{0: string, 1: string, 2?: bool}> */
    public static function tabRoutes(): array
    {
        return [
            'show' => ['GET', '{id}'],
            'add item' => ['POST', '{id}/items'],
            'remove item' => ['DELETE', '{id}/items/{itemId}'],
            'close' => ['POST', '{id}/close'],
            'reopen' => ['POST', '{id}/reopen', true],
        ];
    }

    public function test_other_tenant_item_is_not_removed_through_an_own_tab(): void
    {
        // Arrange
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $this->openWalkIn($other);
        $foreignItem = $this->inUnit($other, fn (): int => TabItem::query()->sole()->id);
        $ownTab = $this->openWalkIn($owner);

        // Act
        $response = $this->deleteJson("/api/sales/tabs/{$ownTab}/items/{$foreignItem}");

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'TAB_ITEM_NOT_FOUND');
        $this->assertSame([$foreignItem], $this->inUnit($other, fn (): array => TabItem::query()->pluck('id')->all()));
        $this->assertSame(1, $this->inUnit($owner, fn (): int => TabItem::query()->count()));
    }

    public function test_other_tenant_tabs_and_bookings_stay_out_of_the_list_and_of_from_booking(): void
    {
        // Arrange
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $this->openWalkIn($other);
        $foreign = $this->bookingRequest($other, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $list = $this->getJson('/api/sales/tabs?status=open');
        $fromBooking = $this->postJson("/api/sales/tabs/from-booking/{$foreign->id}");

        // Assert
        $this->assertSame([], $list->assertOk()->json());
        $fromBooking->assertNotFound()->assertJsonPath('code', 'BOOKING_REQUEST_NOT_FOUND');
        $this->assertSame(1, $this->inUnit($other, fn (): int => Tab::query()->count()));
    }

    #[DataProvider('allRoutes')]
    public function test_every_route_needs_a_login(string $method, string $path): void
    {
        // Arrange: nobody signed in.

        // Act
        $response = $this->json($method, "/api/sales/tabs{$path}");

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function allRoutes(): array
    {
        return [
            'list' => ['GET', '?status=open'],
            'open walk-in' => ['POST', ''],
            'open from booking' => ['POST', '/from-booking/1'],
            'show' => ['GET', '/1'],
            'add item' => ['POST', '/1/items'],
            'remove item' => ['DELETE', '/1/items/1'],
            'close' => ['POST', '/1/close'],
            'reopen' => ['POST', '/1/reopen'],
        ];
    }

    /** @return list<array<int, mixed>> every row of the unit these routes may touch */
    private function rows(User $owner): array
    {
        return $this->inUnit($owner, fn (): array => array_map(
            static fn (string $model): array => $model::query()->orderBy('id')->get()->toArray(),
            [Tab::class, TabItem::class, RevenueEntry::class, CommissionEntry::class],
        ));
    }
}

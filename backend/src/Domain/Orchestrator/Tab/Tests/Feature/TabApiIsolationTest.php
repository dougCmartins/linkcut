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
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The tabs of a barbershop do not exist for another one, whatever the route. */
final class TabApiIsolationTest extends TestCase
{
    use RefreshDatabase;
    use TabFixtures;

    private const PAYMENT = ['method' => 'pix', 'amount_in_cents' => 1000];

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    #[DataProvider('tabRoutes')]
    public function test_other_tenant_tab_is_not_found_on_every_endpoint(string $method, string $path, bool $closed = false): void
    {
        // Arrange: tenant B has a walk-in tab and the tab of an appointment, both with a payment; A sends a product of its own.
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $productId = $this->productId($owner);
        $tabIds = [$this->openWalkIn($other), $this->openBookingTab($other)[0]];
        foreach ($tabIds as $tabId) {
            $this->postJson("/api/sales/tabs/{$tabId}/payments", self::PAYMENT)->assertSuccessful();
        }
        if ($closed) {
            array_map(fn (int $tabId) => $this->postJson("/api/sales/tabs/{$tabId}/close")->assertOk(), $tabIds);
        }
        $itemIds = $this->inUnit($other, fn (): array => TabItem::query()->pluck('id', 'tab_id')->all());
        $paymentIds = $this->inUnit($other, fn (): array => TabPayment::query()->pluck('id', 'tab_id')->all());
        $before = $this->rows($other);
        $this->actingAsOwner($owner);

        // Act
        $responses = array_map(fn (int $tabId) => $this->json(
            $method,
            '/api/sales/tabs/'.strtr($path, [
                '{id}' => (string) $tabId,
                '{itemId}' => (string) $itemIds[$tabId],
                '{paymentId}' => (string) $paymentIds[$tabId],
            ]),
            ['kind' => 'product', 'ref_id' => $productId, ...self::PAYMENT],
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
            'add payment' => ['POST', '{id}/payments'],
            'remove payment' => ['DELETE', '{id}/payments/{paymentId}'],
            'discard' => ['DELETE', '{id}'],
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

    /** AC13 on the pricing routes: they are not in the provider above because each one carries a body of its own. */
    public function test_other_tenant_tab_is_not_found_on_the_pricing_routes(): void
    {
        // Arrange
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $foreignTab = $this->openWalkIn($other);
        $foreignItem = $this->inUnit($other, fn (): int => TabItem::query()->sole()->id);
        $before = $this->rows($other);
        $this->actingAsOwner($owner);

        // Act
        $responses = [
            $this->patchJson("/api/sales/tabs/{$foreignTab}/items/{$foreignItem}", ['is_courtesy' => true]),
            $this->patchJson("/api/sales/tabs/{$foreignTab}/items/{$foreignItem}", ['charged_in_cents' => 1]),
            $this->putJson("/api/sales/tabs/{$foreignTab}/discount", ['percent' => 10]),
            $this->putJson("/api/sales/tabs/{$foreignTab}/discount", ['discount_in_cents' => 100]),
        ];

        // Assert
        foreach ($responses as $response) {
            $response->assertNotFound()->assertJsonPath('code', 'TAB_NOT_FOUND');
        }
        $this->assertSame($before, $this->rows($other));
    }

    /**
     * The tenant scope tells barbershops apart, never two tabs of the same one: the item of the route has to belong
     * to the tab of the route.
     */
    public function test_item_of_another_tab_of_the_unit_is_not_changed(): void
    {
        // Arrange: two sales of the same barbershop, each with its own item.
        $owner = $this->barbershop();
        $firstTab = $this->openWalkIn($owner);
        $secondTab = $this->openWalkIn($owner);
        $firstItem = $this->inUnit($owner, fn (): int => TabItem::query()->where('tab_id', $firstTab)->sole()->id);

        // Act
        $response = $this->patchJson("/api/sales/tabs/{$secondTab}/items/{$firstItem}", ['is_courtesy' => true]);

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'TAB_ITEM_NOT_FOUND');
        $this->assertSame(
            [3500, 0, false],
            $this->inUnit($owner, fn (): array => array_values(TabItem::query()->whereKey($firstItem)->sole()
                ->only(['charged_in_cents', 'discount_in_cents', 'is_courtesy']))),
        );
    }

    public function test_other_tenant_payment_is_not_removed_through_an_own_tab(): void
    {
        // Arrange
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $foreignTab = $this->openWalkIn($other);
        $foreignPayment = $this->postJson("/api/sales/tabs/{$foreignTab}/payments", self::PAYMENT)->assertSuccessful()->json('payments.0.id');
        $ownTab = $this->openWalkIn($owner);

        // Act
        $response = $this->deleteJson("/api/sales/tabs/{$ownTab}/payments/{$foreignPayment}");

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'TAB_PAYMENT_NOT_FOUND');
        $this->assertSame([$foreignPayment], $this->inUnit($other, fn (): array => TabPayment::query()->pluck('id')->all()));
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
            'change item' => ['PATCH', '/1/items/1'],
            'discount' => ['PUT', '/1/discount'],
            'add payment' => ['POST', '/1/payments'],
            'remove payment' => ['DELETE', '/1/payments/1'],
            'discard' => ['DELETE', '/1'],
            'close' => ['POST', '/1/close'],
            'reopen' => ['POST', '/1/reopen'],
        ];
    }

    /** @return list<array<int, mixed>> every row of the unit these routes may touch */
    private function rows(User $owner): array
    {
        return $this->inUnit($owner, fn (): array => array_map(
            static fn (string $model): array => $model::query()->orderBy('id')->get()->toArray(),
            [Tab::class, TabItem::class, TabPayment::class, RevenueEntry::class, CommissionEntry::class],
        ));
    }
}

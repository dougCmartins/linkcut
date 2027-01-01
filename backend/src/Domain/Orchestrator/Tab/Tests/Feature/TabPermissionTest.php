<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Orchestrator\Tab\Tests\Support\TabFixtures;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Support\SeedStaffSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

/** Who sees and changes which tab through the routes, what the list brings, and what the routes refuse. */
final class TabPermissionTest extends TestCase
{
    use RefreshDatabase;
    use TabFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_team_barber_sees_only_own_booking_tabs(): void
    {
        // Arrange: seeing the unit agenda is read-only and does not open the tabs of the others.
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        $productId = $this->productId($owner);
        [$ownTab] = $this->openBookingTab($owner, $staffId);
        [$colleagueTab] = $this->openBookingTab($owner, startsAt: '10:00');
        $walkIn = $this->openWalkIn($owner);
        $colleagueItem = $this->inUnit($owner, fn (): int => TabItem::query()->where('tab_id', $colleagueTab)->sole()->id);
        $product = ['kind' => 'product', 'ref_id' => $productId, 'quantity' => 2];

        // Act
        $ownerList = $this->getJson('/api/sales/tabs?status=open');
        $this->actingAsOwner($barber);
        $barberList = $this->getJson('/api/sales/tabs?status=open');
        $shown = $this->getJson("/api/sales/tabs/{$ownTab}");
        $added = $this->postJson("/api/sales/tabs/{$ownTab}/items", $product);
        $removed = $this->deleteJson("/api/sales/tabs/{$ownTab}/items/{$added->json('items.1.id')}");
        $closed = $this->postJson("/api/sales/tabs/{$ownTab}/close");
        $closedList = $this->getJson('/api/sales/tabs?status=closed');
        $refusals = [
            $this->getJson("/api/sales/tabs/{$colleagueTab}"),
            $this->postJson("/api/sales/tabs/{$colleagueTab}/items", $product),
            $this->deleteJson("/api/sales/tabs/{$colleagueTab}/items/{$colleagueItem}"),
            $this->postJson("/api/sales/tabs/{$colleagueTab}/close"),
        ];

        // Assert
        $this->assertSame([$walkIn, $colleagueTab, $ownTab], $ownerList->assertOk()->json('*.id'));
        $this->assertSame([$ownTab], $barberList->assertOk()->json('*.id'));
        $shown->assertOk()->assertJsonPath('id', $ownTab)->assertJsonCount(1, 'items');
        $added->assertSuccessful()->assertJsonCount(2, 'items');
        $removed->assertOk()->assertJsonCount(1, 'items');
        $closed->assertOk()->assertJsonPath('status', 'closed');
        $this->assertSame([$ownTab], $closedList->assertOk()->json('*.id'));
        foreach ($refusals as $refusal) {
            $refusal->assertNotFound()->assertJsonPath('code', 'TAB_NOT_FOUND');
        }
        $this->inUnit($owner, function () use ($colleagueTab, $colleagueItem): void {
            $this->assertSame(TabStatus::Open, Tab::query()->findOrFail($colleagueTab)->status);
            $this->assertSame([$colleagueItem], TabItem::query()->where('tab_id', $colleagueTab)->pluck('id')->all());
        });
    }

    public function test_barber_list_never_reads_the_items_and_payments_of_the_others(): void
    {
        // Arrange: one own tab among two of a colleague and a walk-in, each with one item and one payment.
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [$ownTab] = $this->openBookingTab($owner, $staffId);
        $otherTabs = [$this->openBookingTab($owner, startsAt: '10:00')[0], $this->openBookingTab($owner, startsAt: '11:00')[0], $this->openWalkIn($owner)];
        foreach ([$ownTab, ...$otherTabs] as $tabId) {
            $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'pix', 'amount_in_cents' => 1000])->assertSuccessful();
        }
        $read = [];
        foreach ([TabItem::class, TabPayment::class] as $model) {
            $model::retrieved(function (TabItem|TabPayment $line) use (&$read): void {
                $read[$line::class][] = $line->tab_id;
            });
        }

        // Act
        $forOwner = $this->getJson('/api/sales/tabs?status=open');
        [$readForOwner, $read] = [$read, []];
        $this->actingAsOwner($barber);
        $forBarber = $this->getJson('/api/sales/tabs?status=open');

        // Assert
        $forOwner->assertOk()->assertJsonCount(4);
        $this->assertSame([4, 4], [count($readForOwner[TabItem::class]), count($readForOwner[TabPayment::class])], 'The listener sees every line read.');
        $this->assertSame([$ownTab], $forBarber->assertOk()->json('*.id'));
        $forBarber->assertJsonCount(1, '0.items')->assertJsonCount(1, '0.payments');
        $this->assertSame([TabItem::class => [$ownTab], TabPayment::class => [$ownTab]], $read);
    }

    public function test_item_of_a_colleague_tab_is_not_removed_through_an_own_tab(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [$ownTab] = $this->openBookingTab($owner, $staffId);
        [$colleagueTab] = $this->openBookingTab($owner, startsAt: '10:00');
        $colleagueItem = $this->inUnit($owner, fn (): int => TabItem::query()->where('tab_id', $colleagueTab)->sole()->id);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->deleteJson("/api/sales/tabs/{$ownTab}/items/{$colleagueItem}");

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'TAB_ITEM_NOT_FOUND');
        $this->assertSame([$ownTab, $colleagueTab], $this->inUnit($owner, fn (): array => TabItem::query()->orderBy('id')->pluck('tab_id')->all()));
    }

    /** AC37: the barber of the appointment puts items on the tab, but the money of a line is the owner's call (D4). */
    public function test_team_barber_cannot_discount_courtesy_or_edit_value(): void
    {
        // Arrange: the tab of an appointment of the barber, with the service the appointment put on it.
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [$tabId] = $this->openBookingTab($owner, $staffId);
        $itemId = $this->inUnit($owner, fn (): int => TabItem::query()->where('tab_id', $tabId)->sole()->id);
        $changes = ['is_courtesy' => true, 'discount_in_cents' => 1000, 'charged_in_cents' => 1];

        // Act
        $this->actingAsOwner($barber);
        $refusals = array_map(
            fn (string $field, int|bool $value) => $this->patchJson("/api/sales/tabs/{$tabId}/items/{$itemId}", [$field => $value]),
            array_keys($changes),
            array_values($changes),
        );
        $refusals[] = $this->putJson("/api/sales/tabs/{$tabId}/discount", ['percent' => 10]);
        $lineAfterRefusals = $this->inUnit($owner, fn (): array => [
            ...TabItem::query()->whereKey($itemId)->sole()->only(['charged_in_cents', 'discount_in_cents', 'is_courtesy']),
            'tab_discount' => Tab::query()->findOrFail($tabId)->discount_in_cents,
        ]);
        $this->actingAsOwner($owner);
        $allowed = [
            $this->patchJson("/api/sales/tabs/{$tabId}/items/{$itemId}", ['discount_in_cents' => 1000]),
            $this->putJson("/api/sales/tabs/{$tabId}/discount", ['percent' => 10]),
        ];

        // Assert
        foreach ($refusals as $refusal) {
            $refusal->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        }
        $this->assertSame(
            ['charged_in_cents' => 5000, 'discount_in_cents' => 0, 'is_courtesy' => false, 'tab_discount' => 0],
            $lineAfterRefusals,
        );
        $allowed[0]->assertOk()->assertJsonPath('items.0.charged_in_cents', 4000)->assertJsonPath('items.0.discount_in_cents', 1000);
        $allowed[1]->assertOk()->assertJsonPath('discount_in_cents', 400)->assertJsonPath('total_in_cents', 3600);
    }

    public function test_barber_without_see_prices_gets_no_money_values(): void
    {
        // Arrange: a barber is created without the "see prices" permission.
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [$tabId] = $this->openBookingTab($owner, $staffId);
        $this->inUnit($owner, fn () => TabPayment::query()->create(['tab_id' => $tabId, 'method' => PaymentMethod::Pix, 'amount_in_cents' => 5000]));

        // Act
        $this->actingAsOwner($owner);
        $forOwner = $this->getJson("/api/sales/tabs/{$tabId}");
        $this->actingAsOwner($barber);
        $forBarber = $this->getJson("/api/sales/tabs/{$tabId}");

        // Assert
        $forOwner->assertOk()->assertJsonPath('total_in_cents', 5000);
        $forBarber->assertOk()->assertJsonPath('id', $tabId)->assertJsonPath('items.0.name', 'Corte')->assertJsonPath('payments.0.method', 'pix');
        $moneyPaths = [
            'discount_in_cents', 'subtotal_in_cents', 'tip_in_cents', 'total_in_cents', 'paid_in_cents',
            'items.0.list_price_in_cents', 'items.0.charged_in_cents', 'items.0.discount_in_cents',
            'items.0.tab_discount_share_in_cents', 'items.0.cost_in_cents', 'payments.0.amount_in_cents',
        ];
        $money = Arr::only(Arr::dot($forBarber->json()), $moneyPaths);
        $this->assertEqualsCanonicalizing($moneyPaths, array_keys($money), 'The keys stay in the answer.');
        $this->assertSame([], array_filter($money, static fn (mixed $value): bool => $value !== null));
    }

    public function test_team_barber_records_payments_only_on_own_booking_tabs(): void
    {
        // Arrange: each tab of the others already has a payment.
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        [$ownTab] = $this->openBookingTab($owner, $staffId);
        [$colleagueTab] = $this->openBookingTab($owner, startsAt: '10:00');
        $walkIn = $this->openWalkIn($owner);
        $payment = ['method' => 'pix', 'amount_in_cents' => 1000];
        $colleaguePayment = $this->postJson("/api/sales/tabs/{$colleagueTab}/payments", $payment)->assertSuccessful()->json('payments.0.id');
        $walkInPayment = $this->postJson("/api/sales/tabs/{$walkIn}/payments", $payment)->assertSuccessful()->json('payments.0.id');
        $this->actingAsOwner($barber);

        // Act
        $recorded = $this->postJson("/api/sales/tabs/{$ownTab}/payments", $payment);
        $notFound = [
            $this->postJson("/api/sales/tabs/{$colleagueTab}/payments", $payment),
            $this->deleteJson("/api/sales/tabs/{$colleagueTab}/payments/{$colleaguePayment}"),
        ];
        $forbidden = [
            $this->postJson("/api/sales/tabs/{$walkIn}/payments", $payment),
            $this->deleteJson("/api/sales/tabs/{$walkIn}/payments/{$walkInPayment}"),
        ];
        $throughOwnTab = $this->deleteJson("/api/sales/tabs/{$ownTab}/payments/{$colleaguePayment}");
        $tabsWithPayment = $this->inUnit($owner, fn (): array => TabPayment::query()->orderBy('id')->pluck('tab_id')->all());
        $removed = $this->deleteJson("/api/sales/tabs/{$ownTab}/payments/{$recorded->json('payments.0.id')}");

        // Assert
        $recorded->assertSuccessful()->assertJsonCount(1, 'payments');
        foreach ($notFound as $refusal) {
            $refusal->assertNotFound()->assertJsonPath('code', 'TAB_NOT_FOUND');
        }
        foreach ($forbidden as $refusal) {
            $refusal->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        }
        $throughOwnTab->assertNotFound()->assertJsonPath('code', 'TAB_PAYMENT_NOT_FOUND');
        $this->assertSame([$colleagueTab, $walkIn, $ownTab], $tabsWithPayment);
        $removed->assertOk()->assertJsonCount(0, 'payments');
    }

    public function test_barber_without_see_prices_gets_no_money_values_from_the_payment_routes(): void
    {
        // Arrange: a barber is created without the "see prices" permission.
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        [$tabId] = $this->openBookingTab($owner, $staffId);
        $this->actingAsOwner($barber);

        // Act
        $first = $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'cash', 'amount_in_cents' => 2000]);
        $second = $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'pix', 'amount_in_cents' => 3000]);
        $removed = $this->deleteJson("/api/sales/tabs/{$tabId}/payments/{$first->json('payments.0.id')}");

        // Assert: the amount is saved, only the answer hides it.
        foreach (['cash' => $first, 'pix' => $removed] as $method => $response) {
            $response->assertSuccessful()->assertJsonCount(1, 'payments')->assertJsonPath('payments.0.method', $method);
        }
        foreach ([$first, $second, $removed] as $response) {
            $money = array_filter(Arr::dot($response->json()), static fn (string $path): bool => str_ends_with($path, '_in_cents'), ARRAY_FILTER_USE_KEY);
            $this->assertArrayHasKey('payments.0.amount_in_cents', $money);
            $this->assertArrayHasKey('paid_in_cents', $money);
            $this->assertSame([], array_filter($money, static fn (mixed $value): bool => $value !== null));
        }
        $this->assertSame(3000, $this->inUnit($owner, fn (): int => TabPayment::query()->sole()->amount_in_cents));
    }

    public function test_walk_in_is_owner_only(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $tabId = $this->openWalkIn($owner);
        $item = $this->inUnit($owner, fn (): TabItem => TabItem::query()->sole());

        // Act
        $this->actingAsOwner($barber);
        $refusals = [
            $this->postJson('/api/sales/tabs'),
            $this->getJson("/api/sales/tabs/{$tabId}"),
            $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'product', 'ref_id' => $item->ref_id]),
            $this->deleteJson("/api/sales/tabs/{$tabId}/items/{$item->id}"),
            $this->postJson("/api/sales/tabs/{$tabId}/close"),
        ];
        $openAfterRefusals = $this->inUnit($owner, fn (): array => [Tab::query()->sole()->status, TabItem::query()->count()]);
        $this->actingAsOwner($owner);
        $closed = $this->postJson("/api/sales/tabs/{$tabId}/close");

        // Assert
        foreach ($refusals as $refusal) {
            $refusal->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        }
        $this->assertSame([TabStatus::Open, 1], $openAfterRefusals);
        $closed->assertOk()->assertJsonPath('status', 'closed')->assertJsonPath('total_in_cents', 3500);
    }

    public function test_reassigned_booking_tab_follows_the_current_barber(): void
    {
        // Arrange: the tab keeps the first barber; only the appointment changes hands.
        $owner = $this->barbershop();
        [$first, $firstStaffId] = $this->barberStaff($owner);
        [$second, $secondStaffId] = $this->barberStaff($owner);
        $this->inUnit($owner, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $secondStaffId));
        [$tabId, $booking] = $this->openBookingTab($owner, $firstStaffId);
        $this->actingAsOwner($owner);
        $this->postJson("/api/schedule/requests/{$booking->id}/reassign", ['staff_id' => $secondStaffId])->assertSuccessful();

        // Act
        $this->actingAsOwner($first);
        [$firstList, $firstShow] = [$this->getJson('/api/sales/tabs?status=open'), $this->getJson("/api/sales/tabs/{$tabId}")];
        $this->actingAsOwner($second);
        [$secondList, $secondShow] = [$this->getJson('/api/sales/tabs?status=open'), $this->getJson("/api/sales/tabs/{$tabId}")];

        // Assert
        $this->assertSame([], $firstList->assertOk()->json());
        $firstShow->assertNotFound()->assertJsonPath('code', 'TAB_NOT_FOUND');
        $this->assertSame([$tabId], $secondList->assertOk()->json('*.id'));
        $secondShow->assertOk()->assertJsonPath('id', $tabId)->assertJsonPath('staff_id', $firstStaffId);
    }

    public function test_from_booking_opens_only_confirmed_appointments_of_today(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $own = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
        $colleague = $this->bookingRequest($owner, '2026-10-19', '10:00', BookingStatus::Confirmed);
        $refusedIds = array_map(static fn (BookingRequest $booking): int => $booking->id, [
            $this->bookingRequest($owner, '2026-10-19', '11:00', BookingStatus::Pending),
            $this->bookingRequest($owner, '2026-10-19', '12:00', BookingStatus::Completed),
            $this->bookingRequest($owner, '2026-10-18', '15:00', BookingStatus::Confirmed),
            $this->bookingRequest($owner, '2026-10-20', '15:00', BookingStatus::Confirmed),
        ]);

        // Act
        $this->actingAsOwner($owner);
        $refusals = array_map(fn (int $id) => $this->postJson("/api/sales/tabs/from-booking/{$id}"), $refusedIds);
        $this->actingAsOwner($barber);
        $forbidden = $this->postJson("/api/sales/tabs/from-booking/{$colleague->id}");
        $tabsAfterRefusals = $this->inUnit($owner, fn (): int => Tab::query()->count());
        $opened = $this->postJson("/api/sales/tabs/from-booking/{$own->id}");

        // Assert
        foreach ($refusals as $refusal) {
            $refusal->assertConflict()->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        }
        $forbidden->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $this->assertSame(0, $tabsAfterRefusals);
        $opened->assertSuccessful()->assertJsonPath('status', 'open')->assertJsonPath('booking_request_id', $own->id)->assertJsonCount(1, 'items');
    }

    public function test_from_booking_twice_returns_the_same_tab(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $first = $this->postJson("/api/sales/tabs/from-booking/{$booking->id}");
        $second = $this->postJson("/api/sales/tabs/from-booking/{$booking->id}");

        // Assert
        $first->assertCreated();
        $second->assertOk();
        $this->assertSame($first->json(), $second->json());
        $this->assertSame([1, 1], $this->inUnit($owner, fn (): array => [Tab::query()->count(), TabItem::query()->count()]));
    }

    public function test_closing_twice_by_route_is_idempotent(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$tabId, $booking] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);

        // Act
        $first = $this->postJson("/api/sales/tabs/{$tabId}/close");
        $second = $this->postJson("/api/sales/tabs/{$tabId}/close");

        // Assert
        $first->assertOk()->assertJsonPath('id', $tabId)->assertJsonPath('status', 'closed')->assertJsonPath('total_in_cents', 5000);
        $second->assertOk();
        $this->assertSame($first->json(), $second->json());
        $this->inUnit($owner, function () use ($tabId, $booking): void {
            $this->assertSame($tabId, RevenueEntry::query()->sole()->tab_id);
            $this->assertSame($tabId, CommissionEntry::query()->sole()->tab_id);
            $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);
        });
    }

    public function test_closed_list_uses_the_day_the_sale_was_closed(): void
    {
        // Arrange: opened on the 19th, closed on the 20th at 22:30 in São Paulo (already the 21st in UTC).
        $owner = $this->barbershop();
        $tabId = $this->openWalkIn($owner);
        $this->travelTo(CarbonImmutable::parse('2026-10-20 22:30', 'America/Sao_Paulo'));

        // Act
        $openFromTheDayBefore = $this->getJson('/api/sales/tabs?status=open');
        $this->postJson("/api/sales/tabs/{$tabId}/close")->assertOk();
        $today = $this->getJson('/api/sales/tabs?status=closed');
        $byDate = [];
        foreach (['2026-10-19', '2026-10-20', '2026-10-21'] as $date) {
            $byDate[$date] = $this->getJson("/api/sales/tabs?status=closed&date={$date}")->assertOk()->json('*.id');
        }

        // Assert
        $this->assertSame([$tabId], $openFromTheDayBefore->assertOk()->json('*.id'));
        $this->assertSame([$tabId], $today->assertOk()->json('*.id'));
        $this->assertSame(['2026-10-19' => [], '2026-10-20' => [$tabId], '2026-10-21' => []], $byDate);
        $this->assertSame('2026-10-20', $this->inUnit($owner, fn (): string => RevenueEntry::query()->sole()->date));
    }

    /** AC26 and AC38 through the routes: a closed tab takes no pricing change, and money out of range is refused. */
    public function test_pricing_routes_refuse_a_closed_tab_and_money_out_of_range(): void
    {
        // Arrange: two sales of one R$ 35 product, one of them already closed.
        $owner = $this->barbershop();
        $openTab = $this->openWalkIn($owner);
        $closedTab = $this->openWalkIn($owner);
        [$openItem, $closedItem] = $this->inUnit($owner, fn (): array => [
            (int) TabItem::query()->where('tab_id', $openTab)->sole()->id,
            (int) TabItem::query()->where('tab_id', $closedTab)->sole()->id,
        ]);
        $this->postJson("/api/sales/tabs/{$closedTab}/close")->assertOk();

        // Act
        $closed = [
            $this->patchJson("/api/sales/tabs/{$closedTab}/items/{$closedItem}", ['is_courtesy' => true]),
            $this->putJson("/api/sales/tabs/{$closedTab}/discount", ['percent' => 10]),
        ];
        $outOfRange = [
            $this->putJson("/api/sales/tabs/{$openTab}/discount", ['percent' => 0]),
            $this->putJson("/api/sales/tabs/{$openTab}/discount", ['percent' => 101]),
            $this->putJson("/api/sales/tabs/{$openTab}/discount", ['discount_in_cents' => 3501]),
            $this->patchJson("/api/sales/tabs/{$openTab}/items/{$openItem}", ['discount_in_cents' => 3501]),
            $this->patchJson("/api/sales/tabs/{$openTab}/items/{$openItem}", ['charged_in_cents' => -1]),
        ];

        // Assert
        foreach ($closed as $refusal) {
            $refusal->assertStatus(409)->assertJsonPath('code', 'TAB_CLOSED');
        }
        foreach ($outOfRange as $refusal) {
            $refusal->assertUnprocessable()->assertJsonPath('code', 'INVALID_DISCOUNT');
        }
        $this->assertSame([3500, 0, false, 0], $this->inUnit($owner, fn (): array => [
            ...array_values(TabItem::query()->whereKey($openItem)->sole()->only(['charged_in_cents', 'discount_in_cents', 'is_courtesy'])),
            Tab::query()->findOrFail($openTab)->discount_in_cents,
        ]));
    }

    /** The body of the pricing routes is checked first, and the answer names the rule that failed, for the screen to translate. */
    public function test_pricing_bodies_are_validated(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openWalkIn($owner);
        $itemId = $this->inUnit($owner, fn (): int => TabItem::query()->where('tab_id', $tabId)->sole()->id);

        // Act
        $responses = [
            'kind.tip_has_no_catalog_item' => $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'tip', 'ref_id' => 1, 'amount_in_cents' => 500]),
            'kind.tip_needs_an_amount' => $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'tip']),
            'amount_in_cents.min' => $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'tip', 'amount_in_cents' => 0]),
            'is_courtesy.required_without_all' => $this->patchJson("/api/sales/tabs/{$tabId}/items/{$itemId}", []),
            'is_courtesy.prohibits' => $this->patchJson("/api/sales/tabs/{$tabId}/items/{$itemId}", ['is_courtesy' => true, 'charged_in_cents' => 100]),
            'discount_in_cents.required_without' => $this->putJson("/api/sales/tabs/{$tabId}/discount", []),
            'discount_in_cents.prohibits' => $this->putJson("/api/sales/tabs/{$tabId}/discount", ['discount_in_cents' => 100, 'percent' => 10]),
        ];

        // Assert
        foreach ($responses as $path => $response) {
            [$field, $reason] = explode('.', $path);
            $response->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED')->assertJsonPath("errors.{$field}.0", $reason);
        }
        $this->assertSame(1, $this->inUnit($owner, fn (): int => TabItem::query()->where('tab_id', $tabId)->count()));
    }

    public function test_list_query_is_validated(): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $responses = [
            'status' => $this->getJson('/api/sales/tabs'),
            'date' => $this->getJson('/api/sales/tabs?status=closed&date=19/10/2026'),
        ];

        // Assert
        foreach ($responses as $field => $response) {
            $response->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED');
            $this->assertSame([$field], array_keys($response->json('errors')));
        }
    }
}

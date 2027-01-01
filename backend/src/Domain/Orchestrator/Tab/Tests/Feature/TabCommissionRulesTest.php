<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Finance\Models\CommissionAdjustment;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Tests\Support\TabFixtures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What each pricing rule of the tab does to the commission: courtesy (AC35), item and tab discounts (AC36, AC38),
 * the tip (AC39) and the percent of a charged service beside a courtesy one (ACN14).
 */
final class TabCommissionRulesTest extends TestCase
{
    use RefreshDatabase;
    use TabFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    /** AC35: the courtesy line is charged 0, so it brings nothing to the base (D2). */
    public function test_courtesy_item_adds_no_commission_base(): void
    {
        // Arrange: "Corte" (R$ 50, 50%) and a R$ 35 product on the tab of an appointment.
        $owner = $this->barbershop();
        [$tabId] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);
        $this->commissionRule($owner, 'Corte', 500);
        $productId = $this->productId($owner);
        $serviceItem = $this->serviceItemId($tabId);
        $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'product', 'ref_id' => $productId])->assertSuccessful();

        // Act
        $courtesy = $this->patchJson("/api/sales/tabs/{$tabId}/items/{$serviceItem}", ['is_courtesy' => true]);
        $closed = $this->postJson("/api/sales/tabs/{$tabId}/close");

        // Assert: only the product is revenue, and the commission has nothing to stand on.
        $courtesy->assertOk()
            ->assertJsonPath('items.0.charged_in_cents', 0)
            ->assertJsonPath('items.0.list_price_in_cents', 5000)
            ->assertJsonPath('subtotal_in_cents', 3500);
        $closed->assertOk()->assertJsonPath('total_in_cents', 3500);
        $this->inUnit($owner, function (): void {
            $this->assertSame(3500, RevenueEntry::query()->sole()->price_in_cents);
            $commission = CommissionEntry::query()->sole();
            $this->assertSame([0, 500, 0], [$commission->base_in_cents, $commission->percent, $commission->amount_in_cents]);
        });
    }

    /**
     * ACN14: with several services the percent is the average weighted by the catalog prices of all the lines
     * (Finance\Actions\CalculateCommission), so the courtesy one leaves. Were it kept, both tabs below would pay
     * 36,7% (500 × 5000/9000 + 200 × 4000/9000) instead of the percent of the service that was really charged.
     */
    public function test_courtesy_service_does_not_change_the_percent_of_the_charged_one(): void
    {
        // Arrange: two tabs with "Corte" (R$ 50, 50%) and "Barba" (R$ 40, 20%); each gives one of them away.
        $owner = $this->barbershop();
        [$cutCharged] = $this->openBookingTab($owner, startsAt: '15:00');
        [$beardCharged] = $this->openBookingTab($owner, startsAt: '10:00');
        $this->actingAsOwner($owner);
        $this->commissionRule($owner, 'Corte', 500);
        $this->commissionRule($owner, 'Barba', 200);
        $courtesies = [];
        foreach ([$cutCharged => 1, $beardCharged => 0] as $tabId => $position) {
            $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'service', 'ref_id' => $this->serviceId($owner, 'Barba')])->assertSuccessful();
            $courtesies[$tabId] = $this->patchJson(
                "/api/sales/tabs/{$tabId}/items/".$this->getJson("/api/sales/tabs/{$tabId}")->json("items.{$position}.id"),
                ['is_courtesy' => true],
            );
        }

        // Act
        foreach ([$cutCharged, $beardCharged] as $tabId) {
            $this->postJson("/api/sales/tabs/{$tabId}/close")->assertOk()->assertJsonPath('status', 'closed');
        }

        // Assert: each tab pays the percent of the service it charged, on the charged amount alone.
        foreach ($courtesies as $courtesy) {
            $courtesy->assertOk()->assertJsonPath('subtotal_in_cents', fn (int $subtotal): bool => $subtotal > 0);
        }
        $this->assertSame(
            [$cutCharged => [5000, 500, 2500], $beardCharged => [4000, 200, 800]],
            $this->inUnit($owner, fn (): array => CommissionEntry::query()->orderBy('tab_id')->get()
                ->mapWithKeys(static fn (CommissionEntry $entry): array => [
                    (int) $entry->tab_id => [(int) $entry->base_in_cents, (int) $entry->percent, (int) $entry->amount_in_cents],
                ])->all()),
        );
    }

    /**
     * AC35 with the system adjustment "Custo do serviço" on: that adjustment takes the cost off the base
     * (Finance\Support\CommissionCalculator), so the cost has to come from the same lines as the base. Were the
     * courtesy cost still counted, the service that was charged would pay for the one given away.
     */
    public function test_courtesy_service_keeps_its_cost_out_of_the_commission(): void
    {
        // Arrange: "Corte" (R$ 50, cost R$ 6, 50%) charged and "Barba" (R$ 40, cost R$ 4) given away.
        $owner = $this->barbershop();
        [$tabId] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);
        $this->commissionRule($owner, 'Corte', 500);
        $this->activateServiceCostAdjustment();
        $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'service', 'ref_id' => $this->serviceId($owner, 'Barba')])->assertSuccessful();
        $beardItem = (int) $this->getJson("/api/sales/tabs/{$tabId}")->assertOk()->json('items.1.id');
        $this->patchJson("/api/sales/tabs/{$tabId}/items/{$beardItem}", ['is_courtesy' => true])->assertOk();

        // Act
        $closed = $this->postJson("/api/sales/tabs/{$tabId}/close");

        // Assert: base 5000 − 600 (the cost of the charged service alone), never 5000 − 1000.
        $closed->assertOk()->assertJsonPath('total_in_cents', 5000);
        $this->inUnit($owner, function (): void {
            $revenue = RevenueEntry::query()->sole();
            $this->assertSame([5000, 1000], [(int) $revenue->price_in_cents, (int) $revenue->cost_in_cents], 'Both services were done: the revenue keeps both costs.');
            $commission = CommissionEntry::query()->sole();
            $this->assertSame([4400, 500, 2200], [(int) $commission->base_in_cents, (int) $commission->percent, (int) $commission->amount_in_cents]);
        });
    }

    /** AC36 and AC38 on the commission: the discount of the line and the share it takes of the tab discount both come off. */
    public function test_item_and_tab_discounts_reduce_the_commission_base(): void
    {
        // Arrange: "Corte" (R$ 50, 50%) with R$ 10 off the line, plus a R$ 10 product; then 10% off the whole tab.
        $owner = $this->barbershop();
        [$tabId] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);
        $this->commissionRule($owner, 'Corte', 500);
        $serviceItem = $this->serviceItemId($tabId);
        $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'product', 'ref_id' => $this->productId($owner, 1000)])->assertSuccessful();

        // Act
        $discounted = $this->patchJson("/api/sales/tabs/{$tabId}/items/{$serviceItem}", ['discount_in_cents' => 1000]);
        $tabDiscount = $this->putJson("/api/sales/tabs/{$tabId}/discount", ['percent' => 10]);
        $closed = $this->postJson("/api/sales/tabs/{$tabId}/close");

        // Assert: subtotal 5000 (4000 + 1000), 10% = 500 split 400 / 100, so the base is 4000 − 400.
        $discounted->assertOk()->assertJsonPath('items.0.charged_in_cents', 4000)->assertJsonPath('items.0.discount_in_cents', 1000);
        $tabDiscount->assertOk()->assertJsonPath('discount_in_cents', 500)->assertJsonPath('total_in_cents', 4500);
        $closed->assertOk()->assertJsonPath('total_in_cents', 4500);
        $this->inUnit($owner, function (): void {
            $this->assertSame(4500, RevenueEntry::query()->sole()->price_in_cents);
            $commission = CommissionEntry::query()->sole();
            $this->assertSame([3600, 500, 1800], [$commission->base_in_cents, $commission->percent, $commission->amount_in_cents]);
        });
    }

    /** AC39: the tip is money of the barber, not of the barbershop: out of the revenue and out of the commission (D1). */
    public function test_tip_stays_out_of_revenue_and_commission(): void
    {
        // Arrange: "Corte" (R$ 50, 50%) with a R$ 7 tip.
        $owner = $this->barbershop();
        [$tabId] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);
        $this->commissionRule($owner, 'Corte', 500);

        // Act
        $tip = $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'tip', 'amount_in_cents' => 700]);
        $closed = $this->postJson("/api/sales/tabs/{$tabId}/close");

        // Assert
        $tip->assertSuccessful()
            ->assertJsonPath('items.1.kind', 'tip')
            ->assertJsonPath('items.1.ref_id', null)
            ->assertJsonPath('items.1.name', 'Gorjeta')
            ->assertJsonPath('items.1.charged_in_cents', 700);
        $closed->assertOk()
            ->assertJsonPath('subtotal_in_cents', 5000)
            ->assertJsonPath('tip_in_cents', 700)
            ->assertJsonPath('total_in_cents', 5700);
        $this->inUnit($owner, function (): void {
            $this->assertSame(5000, RevenueEntry::query()->sole()->price_in_cents);
            $commission = CommissionEntry::query()->sole();
            $this->assertSame([5000, 500, 2500], [$commission->base_in_cents, $commission->percent, $commission->amount_in_cents]);
        });
    }

    /** Turns on the system adjustment "Custo do serviço": the cost of the service leaves the commission base. */
    private function activateServiceCostAdjustment(): void
    {
        $adjustment = collect($this->getJson('/api/finance/commission/adjustments')->assertSuccessful()->json())
            ->firstOrFail('system_key', CommissionAdjustment::SYSTEM_SERVICE_COST);
        $this->putJson("/api/finance/commission/adjustments/{$adjustment['id']}", [...$adjustment, 'active' => true])
            ->assertSuccessful()->assertJsonPath('active', true);
    }

    /** The general rule of a service, in tenths of a percent (500 = 50%). */
    private function commissionRule(User $owner, string $service, int $percent): void
    {
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $this->serviceId($owner, $service), 'staff_id' => null, 'percent' => $percent, 'starts_on' => '2026-01-01',
        ])->assertSuccessful();
    }

    /** The service line the appointment put on the tab when it was opened. */
    private function serviceItemId(int $tabId): int
    {
        return (int) $this->getJson("/api/sales/tabs/{$tabId}")->assertOk()->json('items.0.id');
    }
}

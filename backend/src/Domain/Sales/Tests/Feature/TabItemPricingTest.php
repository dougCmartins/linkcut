<?php

declare(strict_types=1);

namespace Domain\Sales\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Sales\Actions\ApplyTabDiscount;
use Domain\Sales\Actions\ChangeTabItem;
use Domain\Sales\Actions\CreateTab;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\SealTab;
use Domain\Sales\Actions\StoreTabItem;
use Domain\Sales\Actions\UnsealTab;
use Domain\Sales\Data\ApplyTabDiscountData;
use Domain\Sales\Data\ChangeTabItemData;
use Domain\Sales\Data\CreateTabData;
use Domain\Sales\Data\StoreTabItemData;
use Domain\Sales\Data\TabClosingData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Exceptions\InvalidDiscountException;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Sales\Exceptions\TabItemNotFoundException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\TabItem;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** AC35 to AC39: courtesy, item discount, item value, tab discount and tip inside Sales. */
final class TabItemPricingTest extends TestCase
{
    use RefreshDatabase;

    /** AC35 */
    public function test_courtesy_zeroes_charge_and_keeps_list_price(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        $tab = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabData {
            $tab = $this->openTab();
            $item = $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);

            return app(ChangeTabItem::class)->handle(new ChangeTabItemData(
                tab_id: $tab->id,
                item_id: $item,
                is_courtesy: true,
            ));
        });

        // Assert
        $this->assertTrue($tab->items[0]->is_courtesy);
        $this->assertSame(0, $tab->items[0]->charged_in_cents);
        $this->assertSame(5000, $tab->items[0]->discount_in_cents);
        $this->assertSame(5000, $tab->items[0]->list_price_in_cents);
        $this->assertSame(0, $tab->subtotal_in_cents);
        $this->assertSame(0, $tab->total_in_cents);
    }

    /** AC35 */
    public function test_undoing_courtesy_restores_the_charge(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        $tab = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabData {
            $tab = $this->openTab();
            $item = $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);
            app(ChangeTabItem::class)->handle(new ChangeTabItemData(tab_id: $tab->id, item_id: $item, is_courtesy: true));

            return app(ChangeTabItem::class)->handle(new ChangeTabItemData(
                tab_id: $tab->id,
                item_id: $item,
                is_courtesy: false,
            ));
        });

        // Assert
        $this->assertFalse($tab->items[0]->is_courtesy);
        $this->assertSame(5000, $tab->items[0]->charged_in_cents);
        $this->assertSame(0, $tab->items[0]->discount_in_cents);
        $this->assertSame(5000, $tab->subtotal_in_cents);
    }

    /** AC36 */
    public function test_item_discount_reduces_charge_and_commission_base(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        $closing = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabClosingData {
            $tab = $this->openTab();
            $item = $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);
            app(ChangeTabItem::class)->handle(new ChangeTabItemData(
                tab_id: $tab->id,
                item_id: $item,
                discount_in_cents: 1200,
            ));

            return app(SealTab::class)->handle($tab->id);
        });

        // Assert
        $this->assertSame(3800, $closing->tab->items[0]->charged_in_cents);
        $this->assertSame(1200, $closing->tab->items[0]->discount_in_cents);
        $this->assertSame(5000, $closing->tab->items[0]->list_price_in_cents);
        $this->assertSame([
            'service_id' => 1,
            'catalog_price_in_cents' => 5000,
            'charged_in_cents' => 3800,
            'tab_discount_share_in_cents' => 0,
            'is_courtesy' => false,
            'cost_in_cents' => 0,
            'name' => 'Corte',
        ], $closing->service_lines[0]);
        $this->assertSame(3800, $closing->revenue_in_cents);
    }

    /** AC36 */
    public function test_item_discount_above_the_item_is_refused(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act + Assert
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $tab = $this->openTab();
            $item = $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);

            try {
                app(ChangeTabItem::class)->handle(new ChangeTabItemData(
                    tab_id: $tab->id,
                    item_id: $item,
                    discount_in_cents: 5001,
                ));
                $this->fail('A discount above the item should be refused.');
            } catch (InvalidDiscountException $exception) {
                $this->assertSame('INVALID_DISCOUNT', $exception->getErrorCode());
                $this->assertSame(422, $exception->getHttpStatus());
                $this->assertSame('Discount or value is out of range.', $exception->getMessage());
            }

            $unchanged = app(ChangeTabItem::class)->handle(new ChangeTabItemData(
                tab_id: $tab->id,
                item_id: $item,
                discount_in_cents: 5000,
            ));
            $this->assertSame(0, $unchanged->items[0]->charged_in_cents);
            $this->assertSame(5000, $unchanged->items[0]->discount_in_cents);
        });
    }

    /** AC37 */
    public function test_edit_value_sets_charge_and_clears_discount(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        $tab = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabData {
            $tab = $this->openTab();
            $item = $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);
            app(ChangeTabItem::class)->handle(new ChangeTabItemData(tab_id: $tab->id, item_id: $item, discount_in_cents: 1000));

            return app(ChangeTabItem::class)->handle(new ChangeTabItemData(
                tab_id: $tab->id,
                item_id: $item,
                charged_in_cents: 7000,
            ));
        });

        // Assert
        $this->assertSame(7000, $tab->items[0]->charged_in_cents);
        $this->assertSame(0, $tab->items[0]->discount_in_cents);
        $this->assertFalse($tab->items[0]->is_courtesy);
        $this->assertSame(5000, $tab->items[0]->list_price_in_cents);
        $this->assertSame(7000, $tab->subtotal_in_cents);
    }

    /** AC38 */
    public function test_tab_discount_split_sums_exactly(): void
    {
        // Arrange: 1000 + 2000 + 3000 charged and a tip of 500; R$ 10,00 off the tab.
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        [$closing, $stored] = app(CurrentTenant::class)->run($owner->tenant_id, function (): array {
            $tab = $this->openTab();
            $this->addItem($tab->id, TabItemKind::Service, 'Corte', 1000);
            $this->addItem($tab->id, TabItemKind::Product, 'Pomada', 2000);
            $this->addItem($tab->id, TabItemKind::Product, 'Shampoo', 3000);
            $this->addItem($tab->id, TabItemKind::Tip, 'Gorjeta', 500);
            app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, discount_in_cents: 1000));
            $closing = app(SealTab::class)->handle($tab->id);

            return [$closing, TabItem::query()->where('tab_id', $tab->id)->orderBy('id')
                ->pluck('tab_discount_share_in_cents')->map(static fn ($share): int => (int) $share)->all()];
        });

        // Assert
        $shares = array_map(static fn ($item): int => $item->tab_discount_share_in_cents, $closing->tab->items);
        $this->assertSame([167, 333, 500, 0], $shares);
        $this->assertSame([167, 333, 500, 0], $stored);
        $this->assertSame(1000, array_sum($shares));
        $this->assertSame(167, $closing->service_lines[0]['tab_discount_share_in_cents']);
        $this->assertSame(6000, $closing->tab->subtotal_in_cents);
        $this->assertSame(1000, $closing->tab->discount_in_cents);
        $this->assertSame(5000, $closing->revenue_in_cents);
        $this->assertSame(5500, $closing->tab->total_in_cents);
    }

    /** AC38: the split lives in the closing, so reopening the tab gives it back whole. */
    public function test_unsealing_clears_the_discount_split(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        $reopened = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabData {
            $tab = $this->openTab();
            $this->addItem($tab->id, TabItemKind::Service, 'Corte', 1000);
            $this->addItem($tab->id, TabItemKind::Product, 'Pomada', 2000);
            app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, discount_in_cents: 900));
            app(SealTab::class)->handle($tab->id);

            return app(UnsealTab::class)->handle($tab->id);
        });

        // Assert
        $this->assertSame([0, 0], array_map(static fn ($item): int => $item->tab_discount_share_in_cents, $reopened->items));
    }

    /**
     * AC38 and ADR 0004: the split is one statement, so sealing costs the same for 5 or 20 lines. Prices are all
     * different on purpose: that is the worst case, one share per line.
     */
    public function test_the_discount_split_costs_the_same_for_five_or_twenty_items(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        [$five, $twenty] = app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            $this->sealWithDiscount(5),
            $this->sealWithDiscount(20),
        ]);

        // Assert
        $this->assertSame($five[0], $twenty[0], "5 items: {$five[0]} queries; 20 items: {$twenty[0]} queries");
        // 1100 + … + 3000 = 41000, 10% = 4100; 1100 + … + 1500 = 6500, 10% = 650. One share per line, exact sum.
        $this->assertSame(4100, array_sum($twenty[1]));
        $this->assertSame(650, array_sum($five[1]));
        $this->assertCount(20, array_unique($twenty[1]));
        $this->assertCount(5, array_unique($five[1]));
    }

    /** AC38 */
    public function test_percent_discount_rounds_half_up(): void
    {
        // Arrange: subtotal 1010; 15% is 151,5 cents and goes to 152.
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        $tab = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabData {
            $tab = $this->openTab();
            $this->addItem($tab->id, TabItemKind::Service, 'Corte', 500);
            $this->addItem($tab->id, TabItemKind::Product, 'Pomada', 510);

            return app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, percent: 15));
        });

        // Assert
        $this->assertSame(1010, $tab->subtotal_in_cents);
        $this->assertSame(152, $tab->discount_in_cents);
        $this->assertSame(858, $tab->total_in_cents);
    }

    /** AC38 */
    public function test_discount_above_subtotal_is_refused(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act + Assert
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $tab = $this->openTab();
            $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);
            $this->addItem($tab->id, TabItemKind::Tip, 'Gorjeta', 1000);

            try {
                app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, discount_in_cents: 5001));
                $this->fail('A discount above the subtotal should be refused.');
            } catch (InvalidDiscountException $exception) {
                $this->assertSame('INVALID_DISCOUNT', $exception->getErrorCode());
                $this->assertSame(422, $exception->getHttpStatus());
                $this->assertSame('Discount or value is out of range.', $exception->getMessage());
            }

            $applied = app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, discount_in_cents: 5000));
            $this->assertSame(5000, $applied->discount_in_cents);
            $this->assertSame(1000, $applied->total_in_cents);
        });
    }

    /** AC39 */
    public function test_tip_stays_out_of_subtotal_and_adds_to_total(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        $closing = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabClosingData {
            $tab = $this->openTab();
            $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);
            $this->addItem($tab->id, TabItemKind::Tip, 'Gorjeta', 700);
            app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, discount_in_cents: 500));

            return app(SealTab::class)->handle($tab->id);
        });

        // Assert
        $this->assertSame(5000, $closing->tab->subtotal_in_cents);
        $this->assertSame(700, $closing->tab->tip_in_cents);
        $this->assertSame(4500, $closing->revenue_in_cents);
        $this->assertSame(5200, $closing->tab->total_in_cents);
        $this->assertCount(1, $closing->service_lines);
    }

    /** AC35 and AC38 together: a courtesy is charged 0, so it takes no share of the tab discount. */
    public function test_courtesy_takes_no_share_of_the_tab_discount(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act
        $closing = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabClosingData {
            $tab = $this->openTab();
            $courtesy = $this->addItem($tab->id, TabItemKind::Service, 'Corte', 4000);
            $this->addItem($tab->id, TabItemKind::Product, 'Pomada', 1000);
            $this->addItem($tab->id, TabItemKind::Product, 'Shampoo', 3000);
            app(ChangeTabItem::class)->handle(new ChangeTabItemData(tab_id: $tab->id, item_id: $courtesy, is_courtesy: true));
            app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, percent: 10));

            return app(SealTab::class)->handle($tab->id);
        });

        // Assert: subtotal 4000 (1000 + 3000 charged), 10% = 400, split only between the two charged lines.
        $shares = array_map(static fn ($item): int => $item->tab_discount_share_in_cents, $closing->tab->items);
        $this->assertSame([0, 100, 300], $shares);
        $this->assertSame(400, array_sum($shares));
        $this->assertSame(4000, $closing->tab->subtotal_in_cents);
        $this->assertSame(3600, $closing->revenue_in_cents);
        $this->assertTrue($closing->service_lines[0]['is_courtesy']);
        $this->assertSame(0, $closing->service_lines[0]['tab_discount_share_in_cents']);
    }

    /** AC38: the percent is an integer of 1 to 100. */
    public function test_percent_outside_one_to_hundred_is_refused(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act + Assert
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $tab = $this->openTab();
            $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);

            foreach ([0, 101, -5] as $percent) {
                try {
                    app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, percent: $percent));
                    $this->fail("A percent of {$percent} should be refused.");
                } catch (InvalidDiscountException $exception) {
                    $this->assertSame('INVALID_DISCOUNT', $exception->getErrorCode());
                    $this->assertSame(422, $exception->getHttpStatus());
                }
            }

            $this->assertSame(0, app(FindTab::class)->handle(new TabIdData(id: $tab->id))->discount_in_cents);
            $this->assertSame(50, app(ApplyTabDiscount::class)->handle(
                new ApplyTabDiscountData(tab_id: $tab->id, percent: 1),
            )->discount_in_cents);
        });
    }

    /** AC37: the value is 0 or more. */
    public function test_edit_value_accepts_zero_and_refuses_negative(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act + Assert
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $tab = $this->openTab();
            $item = $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);

            $free = app(ChangeTabItem::class)->handle(new ChangeTabItemData(tab_id: $tab->id, item_id: $item, charged_in_cents: 0));
            $this->assertSame(0, $free->items[0]->charged_in_cents);
            $this->assertSame(0, $free->items[0]->discount_in_cents);
            $this->assertFalse($free->items[0]->is_courtesy);
            $this->assertSame(0, $free->subtotal_in_cents);

            try {
                app(ChangeTabItem::class)->handle(new ChangeTabItemData(tab_id: $tab->id, item_id: $item, charged_in_cents: -1));
                $this->fail('A value below zero should be refused.');
            } catch (InvalidDiscountException $exception) {
                $this->assertSame('INVALID_DISCOUNT', $exception->getErrorCode());
                $this->assertSame(422, $exception->getHttpStatus());
            }
        });
    }

    /** G6: neither Action touches the tab or the item of another tenant. */
    public function test_pricing_changes_do_not_reach_another_tenant(): void
    {
        // Arrange
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();
        $this->actingAs($ownerA);

        [$tabA, $itemA] = app(CurrentTenant::class)->run($ownerA->tenant_id, function (): array {
            $tab = $this->openTab();

            return [$tab->id, $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000)];
        });
        [$tabB, $itemB] = app(CurrentTenant::class)->run($ownerB->tenant_id, function (): array {
            $tab = $this->openTab();

            return [$tab->id, $this->addItem($tab->id, TabItemKind::Service, 'Corte', 7000)];
        });

        // Act + Assert
        app(CurrentTenant::class)->run($ownerA->tenant_id, function () use ($tabA, $tabB, $itemB): void {
            try {
                app(ChangeTabItem::class)->handle(new ChangeTabItemData(tab_id: $tabB, item_id: $itemB, is_courtesy: true));
                $this->fail('The tab of another tenant should not be found.');
            } catch (TabNotFoundException $exception) {
                $this->assertSame('TAB_NOT_FOUND', $exception->getErrorCode());
            }

            try {
                app(ChangeTabItem::class)->handle(new ChangeTabItemData(tab_id: $tabA, item_id: $itemB, discount_in_cents: 100));
                $this->fail('The item of another tenant should not be found.');
            } catch (TabItemNotFoundException $exception) {
                $this->assertSame('TAB_ITEM_NOT_FOUND', $exception->getErrorCode());
            }

            try {
                app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tabB, discount_in_cents: 100));
                $this->fail('The tab of another tenant should not be found.');
            } catch (TabNotFoundException $exception) {
                $this->assertSame('TAB_NOT_FOUND', $exception->getErrorCode());
            }
        });

        // Assert: tenant B is exactly as it was.
        app(CurrentTenant::class)->run($ownerB->tenant_id, function () use ($tabB, $itemA): void {
            $tab = app(FindTab::class)->handle(new TabIdData(id: $tabB));
            $this->assertSame(0, $tab->discount_in_cents);
            $this->assertSame(7000, $tab->items[0]->charged_in_cents);
            $this->assertSame(0, $tab->items[0]->discount_in_cents);
            $this->assertFalse($tab->items[0]->is_courtesy);
            $this->assertNull(TabItem::query()->whereKey($itemA)->first());
        });
    }

    /**
     * The item is looked up inside the tab that was given, not only inside the tenant: the status is checked on that
     * tab alone (ChangeTabItem), so an open tab must not be a door into the frozen lines of a closed one.
     */
    public function test_a_closed_tab_item_is_not_reachable_through_an_open_tab(): void
    {
        // Arrange: one closed tab and one open tab, same tenant.
        $owner = User::factory()->create();
        $this->actingAs($owner);

        [$closedTab, $closedItem, $openTab] = app(CurrentTenant::class)->run($owner->tenant_id, function (): array {
            $closed = $this->openTab();
            $closedItem = $this->addItem($closed->id, TabItemKind::Service, 'Corte', 5000);
            app(SealTab::class)->handle($closed->id);
            $open = $this->openTab();
            $this->addItem($open->id, TabItemKind::Product, 'Pomada', 2000);

            return [$closed->id, $closedItem, $open->id];
        });

        // Act + Assert
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($closedTab, $closedItem, $openTab): void {
            try {
                app(ChangeTabItem::class)->handle(new ChangeTabItemData(
                    tab_id: $openTab,
                    item_id: $closedItem,
                    charged_in_cents: 1,
                ));
                $this->fail('An item of another tab should not be found.');
            } catch (TabItemNotFoundException $exception) {
                $this->assertSame('TAB_ITEM_NOT_FOUND', $exception->getErrorCode());
            }

            // The closed tab keeps the line and the totals it was sealed with.
            $closed = app(FindTab::class)->handle(new TabIdData(id: $closedTab));
            $this->assertSame(5000, $closed->items[0]->charged_in_cents);
            $this->assertSame(0, $closed->items[0]->discount_in_cents);
            $this->assertSame(5000, $closed->subtotal_in_cents);
            $this->assertSame(5000, $closed->total_in_cents);
            $this->assertSame(0, $closed->discount_in_cents);
        });
    }

    /**
     * G6, the one that matters: the split is written by an upsert, which is an INSERT, so the TenantScope does not
     * reach it (SealTab::writeShares). Tenant B owns the lines with the ids right next to A's.
     */
    public function test_the_discount_split_does_not_reach_another_tenant(): void
    {
        // Arrange: A's lines first, B's right after, so B holds the next ids. B's shares start at a value of its own.
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();
        $this->actingAs($ownerA);

        $tabA = app(CurrentTenant::class)->run($ownerA->tenant_id, function (): int {
            $tab = $this->openTab();
            $this->addItem($tab->id, TabItemKind::Service, 'Corte', 1000);
            $this->addItem($tab->id, TabItemKind::Product, 'Pomada', 2000);
            $this->addItem($tab->id, TabItemKind::Product, 'Shampoo', 3000);

            return $tab->id;
        });
        $tabB = app(CurrentTenant::class)->run($ownerB->tenant_id, function (): int {
            $tab = $this->openTab();
            $this->addItem($tab->id, TabItemKind::Service, 'Corte', 1000);
            $this->addItem($tab->id, TabItemKind::Product, 'Pomada', 2000);
            $this->addItem($tab->id, TabItemKind::Product, 'Shampoo', 3000);
            TabItem::query()->where('tab_id', $tab->id)->update(['tab_discount_share_in_cents' => 99]);

            return $tab->id;
        });

        // Act
        $closing = app(CurrentTenant::class)->run($ownerA->tenant_id, function () use ($tabA): TabClosingData {
            app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tabA, discount_in_cents: 1000));

            return app(SealTab::class)->handle($tabA);
        });

        // Assert
        $this->assertSame([167, 333, 500], array_map(static fn ($item): int => $item->tab_discount_share_in_cents, $closing->tab->items));
        app(CurrentTenant::class)->run($ownerB->tenant_id, function () use ($tabB): void {
            $this->assertSame([99, 99, 99], TabItem::query()->where('tab_id', $tabB)->orderBy('id')
                ->pluck('tab_discount_share_in_cents')->map(static fn ($share): int => (int) $share)->all());
            $this->assertSame(3, TabItem::query()->count());
        });
    }

    public function test_closed_tab_refuses_pricing_changes(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        // Act + Assert
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $tab = $this->openTab();
            $item = $this->addItem($tab->id, TabItemKind::Service, 'Corte', 5000);
            app(SealTab::class)->handle($tab->id);

            try {
                app(ChangeTabItem::class)->handle(new ChangeTabItemData(tab_id: $tab->id, item_id: $item, is_courtesy: true));
                $this->fail('A closed tab should refuse an item change.');
            } catch (TabClosedException $exception) {
                $this->assertSame('TAB_CLOSED', $exception->getErrorCode());
                $this->assertSame(409, $exception->getHttpStatus());
            }

            try {
                app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, discount_in_cents: 100));
                $this->fail('A closed tab should refuse a tab discount.');
            } catch (TabClosedException $exception) {
                $this->assertSame('TAB_CLOSED', $exception->getErrorCode());
                $this->assertSame(409, $exception->getHttpStatus());
            }
        });
    }

    private function openTab(): TabData
    {
        return app(CreateTab::class)->handle(new CreateTabData(date: '2026-12-07', client_name: 'Ana'));
    }

    /**
     * Seals a tab of `$itemCount` lines of different prices with 10% off: how many queries it took and the shares
     * that were written.
     *
     * @return array{0: int, 1: list<int>}
     */
    private function sealWithDiscount(int $itemCount): array
    {
        $tab = $this->openTab();
        for ($index = 1; $index <= $itemCount; $index++) {
            $this->addItem($tab->id, TabItemKind::Product, "Produto {$index}", 1000 + $index * 100);
        }
        app(ApplyTabDiscount::class)->handle(new ApplyTabDiscountData(tab_id: $tab->id, percent: 10));

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });
        $closing = app(SealTab::class)->handle($tab->id);
        DB::getEventDispatcher()?->forget(QueryExecuted::class);

        return [$queries, array_map(static fn ($item): int => $item->tab_discount_share_in_cents, $closing->tab->items)];
    }

    /** The id of the item that was added. */
    private function addItem(int $tabId, TabItemKind $kind, string $name, int $priceInCents): int
    {
        $tab = app(StoreTabItem::class)->handle(new StoreTabItemData(
            tab_id: $tabId,
            kind: $kind,
            ref_id: $kind === TabItemKind::Tip ? null : 1,
            name: $name,
            quantity: 1,
            list_price_in_cents: $priceInCents,
            charged_in_cents: $priceInCents,
        ));

        return $tab->items[count($tab->items) - 1]->id;
    }
}

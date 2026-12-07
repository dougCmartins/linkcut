<?php

declare(strict_types=1);

namespace Domain\Sales\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Sales\Actions\CreateTab;
use Domain\Sales\Actions\SealTab;
use Domain\Sales\Actions\StoreTabItem;
use Domain\Sales\Actions\StoreTabPayment;
use Domain\Sales\Actions\UnsealTab;
use Domain\Sales\Data\CreateTabData;
use Domain\Sales\Data\StoreTabItemData;
use Domain\Sales\Data\StoreTabPaymentData;
use Domain\Sales\Data\TabClosingData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TabLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_seal_records_totals_and_closes(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        $closing = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabClosingData {
            $tab = app(CreateTab::class)->handle(new CreateTabData(date: '2026-12-07', client_name: 'Ana'));
            app(StoreTabItem::class)->handle(new StoreTabItemData(
                tab_id: $tab->id,
                kind: TabItemKind::Service,
                ref_id: 1,
                name: 'Corte',
                quantity: 1,
                list_price_in_cents: 5000,
                charged_in_cents: 5000,
                cost_in_cents: 600,
            ));
            app(StoreTabItem::class)->handle(new StoreTabItemData(
                tab_id: $tab->id,
                kind: TabItemKind::Tip,
                ref_id: null,
                name: 'Gorjeta',
                quantity: 1,
                list_price_in_cents: 500,
                charged_in_cents: 500,
            ));

            return app(SealTab::class)->handle($tab->id);
        });

        // Assert
        $this->assertSame(TabStatus::Closed, $closing->tab->status);
        $this->assertSame(5000, $closing->tab->subtotal_in_cents);
        $this->assertSame(0, $closing->tab->discount_in_cents);
        $this->assertSame(500, $closing->tab->tip_in_cents);
        $this->assertSame(5500, $closing->tab->total_in_cents);
        $this->assertNotNull($closing->tab->closed_at);
        $this->assertSame($owner->id, $closing->tab->closed_by);
        $this->assertSame(5000, $closing->revenue_in_cents);
    }

    public function test_unseal_reopens(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);

        $reopened = app(CurrentTenant::class)->run($owner->tenant_id, function (): TabData {
            $tab = app(CreateTab::class)->handle(new CreateTabData(date: '2026-12-07'));
            app(StoreTabItem::class)->handle(new StoreTabItemData(
                tab_id: $tab->id,
                kind: TabItemKind::Product,
                ref_id: 9,
                name: 'Pomade',
                quantity: 1,
                list_price_in_cents: 2000,
                charged_in_cents: 2000,
            ));
            app(SealTab::class)->handle($tab->id);

            return app(UnsealTab::class)->handle($tab->id);
        });

        // Assert
        $this->assertSame(TabStatus::Open, $reopened->status);
        $this->assertNull($reopened->closed_at);
        $this->assertNull($reopened->closed_by);
        $this->assertCount(1, $reopened->items);
    }

    public function test_sealed_tab_refuses_item_changes(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $tabId = app(CurrentTenant::class)->run($owner->tenant_id, function (): int {
            $tab = app(CreateTab::class)->handle(new CreateTabData(date: '2026-12-07'));
            app(StoreTabItem::class)->handle(new StoreTabItemData(
                tab_id: $tab->id,
                kind: TabItemKind::Service,
                ref_id: 1,
                name: 'Corte',
                quantity: 1,
                list_price_in_cents: 5000,
                charged_in_cents: 5000,
            ));
            app(SealTab::class)->handle($tab->id);

            return $tab->id;
        });

        // Act & Assert
        $this->expectException(TabClosedException::class);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($tabId): void {
            app(StoreTabItem::class)->handle(new StoreTabItemData(
                tab_id: $tabId,
                kind: TabItemKind::Product,
                ref_id: 2,
                name: 'Gel',
                quantity: 1,
                list_price_in_cents: 1000,
                charged_in_cents: 1000,
            ));
        });
    }

    public function test_sealed_tab_refuses_payment_changes(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $tabId = app(CurrentTenant::class)->run($owner->tenant_id, function (): int {
            $tab = app(CreateTab::class)->handle(new CreateTabData(date: '2026-12-07'));
            app(StoreTabItem::class)->handle(new StoreTabItemData(
                tab_id: $tab->id,
                kind: TabItemKind::Service,
                ref_id: 1,
                name: 'Corte',
                quantity: 1,
                list_price_in_cents: 5000,
                charged_in_cents: 5000,
            ));
            app(SealTab::class)->handle($tab->id);

            return $tab->id;
        });

        // Act & Assert
        $this->expectException(TabClosedException::class);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($tabId): void {
            app(StoreTabPayment::class)->handle(new StoreTabPaymentData(
                tab_id: $tabId,
                method: PaymentMethod::Cash,
                amount_in_cents: 5000,
            ));
        });
    }
}

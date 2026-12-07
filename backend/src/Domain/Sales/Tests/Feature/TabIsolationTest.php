<?php

declare(strict_types=1);

namespace Domain\Sales\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Sales\Actions\CreateTab;
use Domain\Sales\Actions\DeleteTabItem;
use Domain\Sales\Actions\DeleteTabPayment;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\StoreTabItem;
use Domain\Sales\Actions\StoreTabPayment;
use Domain\Sales\Data\CreateTabData;
use Domain\Sales\Data\StoreTabItemData;
use Domain\Sales\Data\StoreTabPaymentData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TabIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_other_tenant_tab_item_and_payment_are_not_found(): void
    {
        // Arrange
        $tenantA = User::factory()->create()->tenant_id;
        $tenantB = User::factory()->create()->tenant_id;

        [$tabBId, $itemBId, $paymentBId] = app(CurrentTenant::class)->run($tenantB, function (): array {
            $tab = app(CreateTab::class)->handle(new CreateTabData(date: '2026-12-07', client_name: 'Other'));
            $withItem = app(StoreTabItem::class)->handle(new StoreTabItemData(
                tab_id: $tab->id,
                kind: TabItemKind::Product,
                ref_id: 1,
                name: 'Pomade',
                quantity: 1,
                list_price_in_cents: 2000,
                charged_in_cents: 2000,
            ));
            $withPayment = app(StoreTabPayment::class)->handle(new StoreTabPaymentData(
                tab_id: $tab->id,
                method: PaymentMethod::Cash,
                amount_in_cents: 2000,
            ));

            return [$tab->id, $withItem->items[0]->id, $withPayment->payments[0]->id];
        });

        // Act & Assert — find tab
        try {
            app(CurrentTenant::class)->run($tenantA, fn () => app(FindTab::class)->handle(new TabIdData(id: $tabBId)));
            $this->fail('Expected TabNotFoundException for foreign tab');
        } catch (TabNotFoundException $e) {
            $this->assertSame('TAB_NOT_FOUND', $e->getErrorCode());
        }

        // Act & Assert — delete item
        try {
            app(CurrentTenant::class)->run($tenantA, fn () => app(DeleteTabItem::class)->handle($tabBId, $itemBId));
            $this->fail('Expected TabNotFoundException for foreign item path');
        } catch (TabNotFoundException) {
            // expected (tab scoped first)
        }

        // Act & Assert — delete payment
        try {
            app(CurrentTenant::class)->run($tenantA, fn () => app(DeleteTabPayment::class)->handle($tabBId, $paymentBId));
            $this->fail('Expected TabNotFoundException for foreign payment path');
        } catch (TabNotFoundException) {
            // expected
        }

        // Assert — unique (tenant_id, tab_id) style: same booking id can exist on another tenant's tab table row ids don't collide across tenants
        $countB = Tab::withoutTenantScope()->where('tenant_id', $tenantB)->whereKey($tabBId)->count();
        $this->assertSame(1, $countB);
        $this->assertSame(0, app(CurrentTenant::class)->run($tenantA, fn () => Tab::query()->count()));
    }
}

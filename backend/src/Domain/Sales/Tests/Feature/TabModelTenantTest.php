<?php

declare(strict_types=1);

namespace Domain\Sales\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TabModelTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_models_are_scoped_by_tenant(): void
    {
        // Arrange
        $tenantA = User::factory()->create()->tenant_id;
        $tenantB = User::factory()->create()->tenant_id;

        $tabBId = app(CurrentTenant::class)->run($tenantB, function (): int {
            $tab = Tab::query()->create([
                'booking_request_id' => null,
                'staff_id' => null,
                'client_name' => 'Other',
                'status' => TabStatus::Open,
                'date' => '2026-12-07',
            ]);
            TabItem::query()->create([
                'tab_id' => $tab->id,
                'kind' => TabItemKind::Product,
                'ref_id' => 1,
                'name' => 'Pomade',
                'quantity' => 1,
                'list_price_in_cents' => 2000,
                'charged_in_cents' => 2000,
            ]);
            TabPayment::query()->create([
                'tab_id' => $tab->id,
                'method' => PaymentMethod::Cash,
                'amount_in_cents' => 2000,
            ]);

            return (int) $tab->id;
        });

        app(CurrentTenant::class)->run($tenantA, function (): void {
            Tab::query()->create([
                'booking_request_id' => null,
                'staff_id' => null,
                'client_name' => 'Mine',
                'status' => TabStatus::Open,
                'date' => '2026-12-07',
            ]);
        });

        // Act
        [$tabs, $items, $payments, $foreignTab] = app(CurrentTenant::class)->run($tenantA, function () use ($tabBId): array {
            return [
                Tab::query()->pluck('client_name')->all(),
                TabItem::query()->count(),
                TabPayment::query()->count(),
                Tab::query()->find($tabBId),
            ];
        });

        // Assert
        $this->assertSame(['Mine'], $tabs);
        $this->assertSame(0, $items);
        $this->assertSame(0, $payments);
        $this->assertNull($foreignTab);
    }
}

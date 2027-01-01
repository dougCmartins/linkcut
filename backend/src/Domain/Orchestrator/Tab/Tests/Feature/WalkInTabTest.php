<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Closure;
use Domain\Catalog\Models\Product;
use Domain\Finance\Actions\WriteCommissionCsv;
use Domain\Finance\Data\CommissionReportQueryData;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Actions\AddTabItem;
use Domain\Orchestrator\Tab\Actions\CloseTab;
use Domain\Orchestrator\Tab\Actions\OpenWalkInTab;
use Domain\Orchestrator\Tab\Actions\RemoveTabItem;
use Domain\Orchestrator\Tab\Data\AddTabItemData;
use Domain\Orchestrator\Tab\Data\ClosedTabData;
use Domain\Orchestrator\Tab\Data\OpenWalkInTabData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Service;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffService;
use Domain\Tenant\Context\CurrentTenant;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Sales without an appointment: opened by the owner, with products or with a service done by a barber. */
final class WalkInTabTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const REPORT_RANGE = 'from=2026-10-01&to=2026-10-31';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_walk_in_without_client_uses_a_generic_name(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $productId = $this->product($owner);
        $this->actingAsOwner($owner);

        // Act
        $tab = $this->open($owner, new OpenWalkInTabData(client_name: '  '));
        $this->add($owner, $tab, TabItemKind::Product, $productId);
        $this->close($owner, $tab);

        // Assert
        $this->assertSame([TabStatus::Open, null, null, null, '2026-10-19'], [$tab->status, $tab->client_name, $tab->staff_id, $tab->booking_request_id, $tab->date]);
        $this->assertSame('Avulso', $this->inUnit($owner, fn (): string => RevenueEntry::query()->sole()->client_name));
    }

    public function test_walk_in_with_a_client_name_keeps_it_in_the_revenue(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $productId = $this->product($owner);
        $this->actingAsOwner($owner);

        // Act
        $tab = $this->open($owner, new OpenWalkInTabData(client_name: ' Bruno Lima '));
        $this->add($owner, $tab, TabItemKind::Product, $productId);
        $this->close($owner, $tab);

        // Assert
        $this->assertSame('Bruno Lima', $this->inUnit($owner, fn (): string => RevenueEntry::query()->sole()->client_name));
    }

    public function test_product_item_freezes_name_and_price(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$pomade, $shampoo] = [$this->product($owner, 'Pomada', 3500), $this->product($owner, 'Shampoo', 2000)];
        $this->actingAsOwner($owner);
        $tab = $this->open($owner);

        // Act
        $this->add($owner, $tab, TabItemKind::Product, $pomade, 2);
        $this->add($owner, $tab, TabItemKind::Product, $shampoo);
        $this->inUnit($owner, fn () => Product::query()->whereKey($pomade)->update(['name' => 'Pomada nova', 'price_in_cents' => 9900]));

        // Assert
        $items = $this->inUnit($owner, fn (): array => TabItem::query()->orderBy('id')
            ->get(['kind', 'ref_id', 'name', 'quantity', 'list_price_in_cents', 'charged_in_cents', 'cost_in_cents'])->toArray());
        $this->assertSame([
            ['kind' => 'product', 'ref_id' => $pomade, 'name' => 'Pomada', 'quantity' => 2, 'list_price_in_cents' => 3500, 'charged_in_cents' => 7000, 'cost_in_cents' => 0],
            ['kind' => 'product', 'ref_id' => $shampoo, 'name' => 'Shampoo', 'quantity' => 1, 'list_price_in_cents' => 2000, 'charged_in_cents' => 2000, 'cost_in_cents' => 0],
        ], $items);
    }

    public function test_inactive_or_foreign_product_is_refused(): void
    {
        // Arrange
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $inactive = $this->product($owner, active: false);
        $foreign = $this->product($other);
        $this->actingAsOwner($owner);
        $tab = $this->open($owner);

        // Act
        $refusals = array_map(
            fn (int $productId): array => $this->refusal(fn () => $this->add($owner, $tab, TabItemKind::Product, $productId)),
            [$inactive, $foreign],
        );

        // Assert
        $this->assertSame([['PRODUCT_NOT_FOUND', 404], ['PRODUCT_NOT_FOUND', 404]], $refusals);
        $this->assertSame(0, $this->inUnit($owner, fn (): int => TabItem::query()->count()));
    }

    public function test_foreign_or_removed_service_is_refused(): void
    {
        // Arrange
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $foreign = $this->serviceId($other, 'Corte');
        $removed = $this->serviceId($owner, 'Barba');
        $this->inUnit($owner, fn () => Service::query()->findOrFail($removed)->delete());
        $this->actingAsOwner($owner);
        $tab = $this->open($owner, new OpenWalkInTabData(staff_id: $this->ownerStaffId($owner)));

        // Act
        $refusals = array_map(
            fn (int $serviceId): array => $this->refusal(fn () => $this->add($owner, $tab, TabItemKind::Service, $serviceId)),
            [$foreign, $removed],
        );

        // Assert
        $this->assertSame([['SERVICE_NOT_FOUND', 404], ['SERVICE_NOT_FOUND', 404]], $refusals);
        $this->assertSame(0, $this->inUnit($owner, fn (): int => TabItem::query()->count()));
    }

    public function test_closing_products_writes_revenue_without_commission(): void
    {
        // Arrange: 22:30 in São Paulo is already the next day in UTC.
        $this->freezeMondayMorning('22:30');
        $owner = $this->barbershop();
        [$pomade, $shampoo] = [$this->product($owner, 'Pomada', 3500), $this->product($owner, 'Shampoo', 2000)];
        $this->actingAsOwner($owner);
        $tab = $this->open($owner, new OpenWalkInTabData(staff_id: $this->ownerStaffId($owner)));
        $this->add($owner, $tab, TabItemKind::Product, $pomade, 2);
        $this->add($owner, $tab, TabItemKind::Product, $shampoo);

        // Act
        $first = $this->close($owner, $tab);
        $second = $this->close($owner, $tab);

        // Assert
        $this->assertNull($first->request);
        $this->assertSame([false, 9000, 0], [$first->already_closed, $first->revenue_in_cents, $first->cost_in_cents]);
        $this->assertSame([...$first->toArray(), 'already_closed' => true], $second->toArray());
        $this->inUnit($owner, function () use ($tab): void {
            $revenue = RevenueEntry::query()->sole();
            $this->assertNull($revenue->booking_request_id);
            $this->assertSame(
                [$tab->id, '2026-10-19', '22:30', 'Pomada, Shampoo', 9000, 0],
                [$revenue->tab_id, $revenue->date, $revenue->time, $revenue->service_name, $revenue->price_in_cents, $revenue->cost_in_cents],
            );
            $this->assertSame(0, CommissionEntry::query()->count());
            $this->assertSame(TabStatus::Closed, Tab::query()->sole()->status);
        });
    }

    public function test_walk_in_sale_shows_in_history_and_month_to_date(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $productId = $this->product($owner, 'Pomada', 3500);
        $this->actingAsOwner($owner);
        $tab = $this->open($owner);
        $this->add($owner, $tab, TabItemKind::Product, $productId);
        $this->close($owner, $tab);

        // Act
        $history = $this->getJson('/api/finance/history?'.self::REPORT_RANGE);
        $month = $this->getJson('/api/finance/month-to-date');

        // Assert
        $history->assertOk()->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.client_name', 'Avulso')
            ->assertJsonPath('items.0.service_name', 'Pomada')
            ->assertJsonPath('items.0.price_in_cents', 3500)
            ->assertJsonPath('summary.total_in_cents', 3500);
        $month->assertOk()->assertJsonPath('revenue_in_cents', 3500);
    }

    public function test_commission_uses_only_service_items(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);

        // Act
        $tab = $this->closedSaleWithService($owner, $staffId);

        // Assert
        $this->inUnit($owner, function () use ($tab, $staffId): void {
            $revenue = RevenueEntry::query()->sole();
            $this->assertSame([12000, 600, 'Corte, Pomada'], [$revenue->price_in_cents, $revenue->cost_in_cents, $revenue->service_name]);
            $commission = CommissionEntry::query()->sole();
            $this->assertNull($commission->booking_request_id);
            $this->assertSame(
                [$tab->id, $staffId, '2026-10-19', 5000, 500, 2500],
                [$commission->tab_id, $commission->staff_id, $commission->date, $commission->base_in_cents, $commission->percent, $commission->amount_in_cents],
            );
        });
    }

    public function test_empty_tab_cannot_close(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $productId = $this->product($owner);
        $this->actingAsOwner($owner);
        $tab = $this->open($owner);
        $withItem = $this->add($owner, $tab, TabItemKind::Product, $productId);
        $this->inUnit($owner, fn () => app(RemoveTabItem::class)->handle(new TabIdData(id: $tab->id), $withItem->items[0]->id));

        // Act
        $refusal = $this->refusal(fn () => $this->close($owner, $tab));

        // Assert
        $this->assertSame(['TAB_EMPTY', 422], $refusal);
        $this->inUnit($owner, function (): void {
            $this->assertSame(TabStatus::Open, Tab::query()->sole()->status);
            $this->assertSame(0, RevenueEntry::query()->count());
        });
    }

    public function test_walk_in_service_needs_a_barber_who_does_it(): void
    {
        // Arrange: nobody, a barber who only does "Barba" and a barber who was switched off.
        $owner = $this->barbershop();
        [$corte, $barba] = [$this->serviceId($owner, 'Corte'), $this->serviceId($owner, 'Barba')];
        [, $onlyBeard] = $this->barberStaff($owner);
        [, $inactive] = $this->barberStaff($owner);
        $this->inUnit($owner, function () use ($onlyBeard, $barba, $inactive): void {
            StaffService::query()->create(['staff_id' => $onlyBeard, 'service_id' => $barba]);
            Staff::query()->whereKey($inactive)->update(['active' => false]);
        });
        $this->actingAsOwner($owner);

        // Act
        $refusals = [];
        foreach ([null, $onlyBeard, $inactive] as $staffId) {
            $tab = $this->open($owner, new OpenWalkInTabData(staff_id: $staffId));
            $refusals[] = $this->refusal(fn () => $this->add($owner, $tab, TabItemKind::Service, $corte));
        }
        $itemsAfterRefusals = $this->inUnit($owner, fn (): int => TabItem::query()->count());
        $tab = $this->open($owner, new OpenWalkInTabData(staff_id: $onlyBeard));
        $accepted = $this->add($owner, $tab, TabItemKind::Service, $barba, 5);

        // Assert
        $this->assertSame(array_fill(0, 3, ['STAFF_SERVICE_UNAVAILABLE', 409]), $refusals);
        $this->assertSame(0, $itemsAfterRefusals);
        $this->assertSame([1, 4000, 400], [$accepted->items[0]->quantity, $accepted->items[0]->charged_in_cents, $accepted->items[0]->cost_in_cents]);
    }

    public function test_foreign_staff_is_refused(): void
    {
        // Arrange
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $foreignStaffId = $this->ownerStaffId($other);
        $this->actingAsOwner($owner);

        // Act
        $refusal = $this->refusal(fn () => $this->open($owner, new OpenWalkInTabData(staff_id: $foreignStaffId)));

        // Assert
        $this->assertSame(['STAFF_NOT_FOUND', 404], $refusal);
        $this->assertSame(0, $this->inUnit($owner, fn (): int => Tab::query()->count()));
    }

    public function test_walk_in_commission_shows_in_report_and_csv(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $tab = $this->closedSaleWithService($owner, $staffId);
        $url = '/api/finance/commission/report?'.self::REPORT_RANGE;

        // Act
        $reports = ['owner' => $this->getJson($url)];
        foreach (['full', 'final'] as $view) {
            $this->actingAsOwner($owner);
            $this->patchJson("/api/team/staff/{$staffId}/permissions", [
                'see_prices' => false, 'see_own_commission' => true, 'see_unit_agenda' => false, 'commission_view' => $view,
            ])->assertSuccessful();
            $this->actingAsOwner($barber);
            $reports[$view] = $this->getJson($url);
        }
        $csv = $this->inUnit($owner, fn (): string => app(WriteCommissionCsv::class)->handle(new CommissionReportQueryData(from: '2026-10-01', to: '2026-10-31')));

        // Assert
        foreach ($reports as $report) {
            $report->assertOk()->assertJsonCount(1, 'entries')
                ->assertJsonPath('entries.0.tab_id', $tab->id)
                ->assertJsonPath('entries.0.booking_request_id', null)
                ->assertJsonPath('entries.0.amount_in_cents', 2500);
        }
        $this->assertStringContainsString("19/10/2026;{$staffId};50,0;50,00;25,00;\r\n", $csv);
    }

    public function test_team_barber_cannot_open_a_walk_in(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $this->actingAsOwner($barber);

        // Act
        $refusal = $this->refusal(fn () => $this->open($owner));

        // Assert
        $this->assertSame(['OWNER_REQUIRED', 403], $refusal);
        $this->assertSame(0, $this->inUnit($owner, fn (): int => Tab::query()->count()));
    }

    public function test_team_barber_cannot_change_the_items_of_a_walk_in(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $productId = $this->product($owner);
        $this->actingAsOwner($owner);
        $tab = $this->open($owner);
        $itemId = $this->add($owner, $tab, TabItemKind::Product, $productId)->items[0]->id;
        $this->actingAsOwner($barber);

        // Act
        $add = $this->refusal(fn () => $this->add($owner, $tab, TabItemKind::Product, $productId));
        $remove = $this->refusal(fn () => $this->inUnit($owner, fn () => app(RemoveTabItem::class)->handle(new TabIdData(id: $tab->id), $itemId)));

        // Assert
        $this->assertSame([['OWNER_REQUIRED', 403], ['OWNER_REQUIRED', 403]], [$add, $remove]);
        $this->assertSame([$itemId], $this->inUnit($owner, fn (): array => TabItem::query()->pluck('id')->all()));
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('invalidItems')]
    public function test_item_input_is_validated(array $input, string $field, ?string $reason = null): void
    {
        // Arrange
        $errors = [];

        // Act
        try {
            AddTabItemData::validate($input);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
        }

        // Assert
        $this->assertSame([$field], array_keys($errors));
        if ($reason !== null) {
            $this->assertSame($reason, $errors[$field][0]);
        }
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string, 2?: string}> */
    public static function invalidItems(): array
    {
        return [
            'quantity below 1' => [['kind' => 'product', 'ref_id' => 1, 'quantity' => 0], 'quantity'],
            'quantity above 99' => [['kind' => 'product', 'ref_id' => 1, 'quantity' => 100], 'quantity'],
            'tip brings no catalog item and needs an amount' => [['kind' => 'tip', 'ref_id' => 1, 'quantity' => 1], 'kind', 'tip_has_no_catalog_item'],
            'item without a product' => [['kind' => 'product', 'quantity' => 1], 'ref_id'],
        ];
    }

    /** "Corte" (R$ 50, 50% of commission) done by the barber plus 2 products of R$ 35. */
    private function closedSaleWithService(User $owner, int $staffId): TabData
    {
        $serviceId = $this->serviceId($owner, 'Corte');
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $serviceId, 'staff_id' => null, 'percent' => 500, 'starts_on' => '2026-01-01',
        ])->assertSuccessful();
        $tab = $this->open($owner, new OpenWalkInTabData(staff_id: $staffId));
        $this->add($owner, $tab, TabItemKind::Service, $serviceId);
        $this->add($owner, $tab, TabItemKind::Product, $this->product($owner, 'Pomada', 3500), 2);

        return $this->close($owner, $tab)->tab;
    }

    private function product(User $owner, string $name = 'Pomada', int $priceInCents = 3500, bool $active = true): int
    {
        return $this->inUnit($owner, fn (): int => Product::query()->create([
            'name' => $name, 'price_in_cents' => $priceInCents, 'is_active' => $active, 'position' => 1,
        ])->id);
    }

    private function open(User $owner, OpenWalkInTabData $data = new OpenWalkInTabData): TabData
    {
        return $this->inUnit($owner, fn (): TabData => app(OpenWalkInTab::class)->handle($data));
    }

    private function add(User $owner, TabData $tab, TabItemKind $kind, int $refId, int $quantity = 1): TabData
    {
        return $this->inUnit($owner, fn (): TabData => app(AddTabItem::class)->handle(
            new TabIdData(id: $tab->id),
            new AddTabItemData(kind: $kind, ref_id: $refId, quantity: $quantity),
        ));
    }

    private function close(User $owner, TabData $tab): ClosedTabData
    {
        return $this->inUnit($owner, fn (): ClosedTabData => app(CloseTab::class)->handle(new TabIdData(id: $tab->id)));
    }

    private function inUnit(User $owner, Closure $callback): mixed
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, $callback);
    }

    /** @return array{0: string, 1: int} error code and HTTP status of the domain error the call must raise */
    private function refusal(Closure $call): array
    {
        try {
            $call();
        } catch (DomainException $exception) {
            return [$exception->getErrorCode(), $exception->getHttpStatus()];
        }
        $this->fail('A domain error was expected.');
    }
}

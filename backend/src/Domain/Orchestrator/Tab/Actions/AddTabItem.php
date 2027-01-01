<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Catalog\Actions\ShowActiveProduct;
use Domain\Catalog\Data\ProductIdData;
use Domain\Orchestrator\CreateAppointment\Exceptions\ServiceNotFoundException;
use Domain\Orchestrator\Tab\Data\AddTabItemData;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\StoreTabItem;
use Domain\Sales\Data\StoreTabItemData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Schedule\Models\BookingRequest;
use Domain\Settings\Actions\ShowBookingOptions;
use Domain\Settings\Actions\ShowService;
use Domain\Settings\Data\ServiceIdData;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\StaffServiceUnavailableException;
use Domain\Team\Support\StaffServiceCoverage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Puts a product, a service or a tip on an open tab, with the name and the price of now frozen in the item.
 * A tip is the only line whose amount comes from the caller (AC39).
 */
final class AddTabItem
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly AssertCanManageTab $assertCanManage,
        private readonly ShowActiveProduct $showProduct,
        private readonly ShowBookingOptions $showBookingOptions,
        private readonly ShowService $showService,
        private readonly FindStaffById $findStaff,
        private readonly StoreTabItem $storeItem,
    ) {}

    public function handle(TabIdData $id, AddTabItemData $data): TabData
    {
        return DB::transaction(function () use ($id, $data): TabData {
            // The lock comes first: the checks below must see the tab as it is once any other change is done.
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            $this->assertCanManage->handle($tab);

            return $this->storeItem->handle(match ($data->kind) {
                TabItemKind::Product => $this->productItem($tab, $data),
                TabItemKind::Service => $this->serviceItem($tab, $data),
                TabItemKind::Tip => $this->tipItem($tab, $data),
            });
        });
    }

    private function productItem(TabData $tab, AddTabItemData $data): StoreTabItemData
    {
        $product = $this->showProduct->handle(new ProductIdData(id: $this->catalogId($data)));

        return new StoreTabItemData(
            tab_id: $tab->id,
            kind: TabItemKind::Product,
            ref_id: $product->id,
            name: $product->name,
            quantity: $data->quantity,
            list_price_in_cents: $product->price_in_cents,
            charged_in_cents: $product->price_in_cents * $data->quantity,
        );
    }

    private function serviceItem(TabData $tab, AddTabItemData $data): StoreTabItemData
    {
        $serviceId = $this->catalogId($data);
        // ShowService also returns removed services (old bookings need them): only what the unit offers now is sold.
        $offered = $this->showBookingOptions->handle()->services->toCollection()->pluck('id');
        if (! $offered->contains($serviceId)) {
            throw new ServiceNotFoundException;
        }
        $this->assertBarberDoesIt($this->barberOf($tab), $serviceId);
        $service = $this->showService->handle(new ServiceIdData(service_id: $serviceId));

        return new StoreTabItemData(
            tab_id: $tab->id,
            kind: TabItemKind::Service,
            ref_id: $service->id,
            name: $service->name,
            quantity: 1,
            list_price_in_cents: $service->price_in_cents,
            charged_in_cents: $service->price_in_cents,
            cost_in_cents: $service->cost_in_cents,
        );
    }

    /**
     * A tip is no catalog line: its name comes from the translations, it points at nothing and it is worth what the
     * caller says. Out of the revenue and of the commission, both of which start from the subtotal (AC39).
     */
    private function tipItem(TabData $tab, AddTabItemData $data): StoreTabItemData
    {
        $amount = $data->amount_in_cents ?? throw new InvalidArgumentException('A tip brings the amount it is worth.');
        if ($amount < 1) {
            throw new InvalidArgumentException('A tip is worth at least one cent.');
        }

        return new StoreTabItemData(
            tab_id: $tab->id,
            kind: TabItemKind::Tip,
            ref_id: null,
            name: (string) __('sales.tip_item_name'),
            quantity: 1,
            list_price_in_cents: $amount,
            charged_in_cents: $amount,
        );
    }

    /** The catalog item a product or a service line points at. */
    private function catalogId(AddTabItemData $data): int
    {
        return $data->ref_id ?? throw new InvalidArgumentException('A product or a service is a catalog item.');
    }

    /** Who is paid for the services: the current barber of the appointment (it may have changed hands) or the one of the sale. */
    private function barberOf(TabData $tab): ?int
    {
        if ($tab->booking_request_id === null) {
            return $tab->staff_id;
        }

        return BookingRequest::query()->find($tab->booking_request_id, ['id', 'staff_id'])?->staff_id;
    }

    /** A service pays commission, so it needs an active barber who does it. */
    private function assertBarberDoesIt(?int $staffId, int $serviceId): void
    {
        if ($staffId === null) {
            throw new StaffServiceUnavailableException;
        }
        $staff = $this->findStaff->handle(new StaffIdData(id: $staffId));
        if (! $staff->active || $staff->removed_at !== null || ! StaffServiceCoverage::filter([$staff->id], [$serviceId])) {
            throw new StaffServiceUnavailableException;
        }
    }
}

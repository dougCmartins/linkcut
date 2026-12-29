<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Catalog\Actions\ShowActiveProduct;
use Domain\Catalog\Data\ProductIdData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\CreateAppointment\Exceptions\ServiceNotFoundException;
use Domain\Orchestrator\StaffAgenda\Actions\AssertCanActOnBooking;
use Domain\Orchestrator\Tab\Data\AddTabItemData;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\StoreTabItem;
use Domain\Sales\Data\StoreTabItemData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Settings\Actions\ShowBookingOptions;
use Domain\Settings\Actions\ShowService;
use Domain\Settings\Data\ServiceIdData;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Team\Exceptions\StaffServiceUnavailableException;
use Domain\Team\Support\StaffServiceCoverage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Puts a product or a service on an open tab, with the name and the price of now frozen in the item. */
final class AddTabItem
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly AssertCanActOnBooking $assertCanActOnBooking,
        private readonly ShowActiveProduct $showProduct,
        private readonly ShowBookingOptions $showBookingOptions,
        private readonly ShowService $showService,
        private readonly FindStaffById $findStaff,
        private readonly StoreTabItem $storeItem,
    ) {}

    public function handle(TabIdData $id, AddTabItemData $data): TabData
    {
        return DB::transaction(function () use ($id, $data): TabData {
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            $this->assertCanManage($tab);

            return $this->storeItem->handle(match ($data->kind) {
                TabItemKind::Product => $this->productItem($tab, $data),
                TabItemKind::Service => $this->serviceItem($tab, $data),
                TabItemKind::Tip => throw new InvalidArgumentException('A tip is not added as a catalog item.'),
            });
        });
    }

    /** The owner acts on any tab; a barber only on the tab of their own appointment. */
    private function assertCanManage(TabData $tab): void
    {
        if ($tab->booking_request_id !== null) {
            $this->assertCanActOnBooking->handle(new BookingRequestIdData(id: $tab->booking_request_id));

            return;
        }
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }
    }

    private function productItem(TabData $tab, AddTabItemData $data): StoreTabItemData
    {
        $product = $this->showProduct->handle(new ProductIdData(id: $data->ref_id));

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
        // ShowService also returns removed services (old bookings need them): only what the unit offers now is sold.
        $offered = $this->showBookingOptions->handle()->services->toCollection()->pluck('id');
        if (! $offered->contains($data->ref_id)) {
            throw new ServiceNotFoundException;
        }
        if ($tab->booking_request_id === null) {
            $this->assertBarberDoesIt($tab->staff_id, $data->ref_id);
        }
        $service = $this->showService->handle(new ServiceIdData(service_id: $data->ref_id));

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

    /** A service of a walk-in sale pays commission, so it needs an active barber who does it. */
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

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Sales\Actions\CreateTab;
use Domain\Sales\Actions\FindTabForBooking;
use Domain\Sales\Actions\StoreTabItem;
use Domain\Sales\Data\CreateTabData;
use Domain\Sales\Data\StoreTabItemData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Support\AllocateCents;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Models\BookingRequest;
use Domain\Settings\Actions\ShowService;
use Domain\Settings\Data\ServiceData;
use Domain\Settings\Data\ServiceIdData;

/**
 * Finds the tab of an appointment or creates it with one item per service. The price frozen at booking is split
 * across the items by catalog price, so they always add up to it. An existing tab comes back untouched.
 * The caller owns the transaction, the permission and the status checks.
 */
final class OpenTabForBooking
{
    private const CLIENT_NAME_MAX_LENGTH = 80;

    public function __construct(
        private readonly FindTabForBooking $findTab,
        private readonly ShowService $showService,
        private readonly CreateTab $createTab,
        private readonly StoreTabItem $storeItem,
    ) {}

    public function handle(BookingRequestIdData $id): TabData
    {
        $existing = $this->findTab->handle($id->id);
        if ($existing !== null) {
            return $existing;
        }

        $booking = BookingRequest::query()->find($id->id) ?? throw new BookingRequestNotFoundException;
        $services = array_map(
            fn (int $serviceId): ServiceData => $this->showService->handle(new ServiceIdData(service_id: $serviceId)),
            $booking->service_ids ?? [$booking->service_id],
        );
        $catalogPrices = array_map(static fn (ServiceData $service): int => $service->price_in_cents, $services);
        $chargedShares = AllocateCents::proportional($booking->price_in_cents ?? array_sum($catalogPrices), $catalogPrices);

        $tab = $this->createTab->handle(new CreateTabData(
            date: $booking->date,
            booking_request_id: $booking->id,
            staff_id: $booking->staff_id,
            client_name: mb_substr($booking->client_name, 0, self::CLIENT_NAME_MAX_LENGTH),
        ));
        foreach ($services as $index => $service) {
            $tab = $this->storeItem->handle(new StoreTabItemData(
                tab_id: $tab->id,
                kind: TabItemKind::Service,
                ref_id: $service->id,
                name: $service->name,
                quantity: 1,
                list_price_in_cents: $service->price_in_cents,
                charged_in_cents: $chargedShares[$index],
                cost_in_cents: $service->cost_in_cents,
            ));
        }

        return $tab;
    }
}

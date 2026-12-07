<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;

final class FindTabForBooking
{
    public function handle(int $bookingRequestId): ?TabData
    {
        $tab = Tab::query()->where('booking_request_id', $bookingRequestId)->first();
        if ($tab === null) {
            return null;
        }
        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab, $items, $payments);
    }
}

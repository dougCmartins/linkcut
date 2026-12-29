<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabIdData;
use Domain\Sales\Models\Tab;

/**
 * The appointment of a tab, or null for a walk-in sale or an unknown tab. It never changes, so it can be read before
 * the transaction that locks the appointment and then the tab.
 */
final class FindTabBookingId
{
    public function handle(TabIdData $data): ?int
    {
        $bookingId = Tab::query()->whereKey($data->id)->value('booking_request_id');

        return $bookingId !== null ? (int) $bookingId : null;
    }
}

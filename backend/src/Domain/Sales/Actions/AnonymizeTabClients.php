<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\BookingIdsData;
use Domain\Sales\Models\Tab;

/**
 * The tabs of a client who deleted the account (LGPD) keep items and amounts, without their name.
 * Every barbershop at once, so without the tenant scope on purpose.
 */
final class AnonymizeTabClients
{
    public function handle(BookingIdsData $data): void
    {
        if ($data->ids === []) {
            return;
        }
        Tab::withoutTenantScope()->whereIn('booking_request_id', $data->ids)->update(['client_name' => __('client.deleted_name')]);
    }
}

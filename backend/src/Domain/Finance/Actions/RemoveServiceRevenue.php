<?php

declare(strict_types=1);

namespace Domain\Finance\Actions;

use Domain\Finance\Data\BookingRequestIdData;
use Domain\Finance\Models\RevenueEntry;
use Illuminate\Support\Facades\Log;

/** Takes a concluded appointment (or tab) out of the history. Nothing happens when there is none. */
final class RemoveServiceRevenue
{
    public function handle(BookingRequestIdData $data): void
    {
        $query = RevenueEntry::query();
        if ($data->tab_id !== null) {
            $query->where('tab_id', $data->tab_id);
        } else {
            $query->where('booking_request_id', $data->booking_request_id);
        }
        $removed = $query->delete();
        Log::info('finance_revenue_removed', [
            'booking_request_id' => $data->booking_request_id,
            'tab_id' => $data->tab_id,
            'removed' => $removed,
        ]);
    }
}

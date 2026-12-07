<?php

declare(strict_types=1);

namespace Domain\Finance\Actions;

use Domain\Finance\Data\BookingRequestIdData;
use Domain\Finance\Models\CommissionEntry;
use Illuminate\Support\Facades\Log;

final class RemoveCommissionEntry
{
    public function handle(BookingRequestIdData $data): void
    {
        $query = CommissionEntry::query();
        if ($data->tab_id !== null) {
            $query->where('tab_id', $data->tab_id);
        } else {
            $query->where('booking_request_id', $data->booking_request_id);
        }
        $deleted = $query->delete();
        if ($deleted > 0) {
            Log::info('finance_commission_removed', [
                'booking_request_id' => $data->booking_request_id,
                'tab_id' => $data->tab_id,
            ]);
        }
    }
}

<?php

declare(strict_types=1);

namespace Domain\Finance\Actions;

use Domain\Finance\Data\RecordRevenueData;
use Domain\Finance\Data\RevenueEntryData;
use Domain\Finance\Models\RevenueEntry;
use Illuminate\Support\Facades\Log;

/**
 * Puts a concluded appointment (or closed tab) in the history. Idempotent by tab_id
 * when set, otherwise by booking_request_id (legacy).
 */
final class RecordServiceRevenue
{
    public function handle(RecordRevenueData $data): RevenueEntryData
    {
        $entry = RevenueEntry::query()->updateOrCreate(
            $this->uniqueKey($data),
            [
                'booking_request_id' => $data->booking_request_id,
                'tab_id' => $data->tab_id,
                'date' => $data->date,
                'time' => $data->time,
                'client_name' => $data->client_name,
                'service_name' => $data->service_name,
                'price_in_cents' => $data->price_in_cents,
                'cost_in_cents' => $data->cost_in_cents,
            ],
        );
        Log::info('finance_revenue_recorded', [
            'booking_request_id' => $data->booking_request_id,
            'tab_id' => $data->tab_id,
            'entry_id' => $entry->id,
        ]);

        return RevenueEntryData::from($entry);
    }

    /** @return array<string, int> */
    private function uniqueKey(RecordRevenueData $data): array
    {
        if ($data->tab_id !== null) {
            return ['tab_id' => $data->tab_id];
        }

        return ['booking_request_id' => (int) $data->booking_request_id];
    }
}

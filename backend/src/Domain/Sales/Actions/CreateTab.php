<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\CreateTabData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;

final class CreateTab
{
    public function handle(CreateTabData $data): TabData
    {
        $tab = Tab::query()->create([
            'booking_request_id' => $data->booking_request_id,
            'staff_id' => $data->staff_id,
            'client_name' => $data->client_name,
            'customer_type' => 'client',
            'status' => TabStatus::Open,
            'date' => $data->date,
            'discount_in_cents' => 0,
            'subtotal_in_cents' => 0,
            'tip_in_cents' => 0,
            'total_in_cents' => 0,
        ]);

        return TabData::fromModels($tab, [], []);
    }
}

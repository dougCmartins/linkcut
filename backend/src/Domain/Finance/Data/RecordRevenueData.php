<?php

declare(strict_types=1);

namespace Domain\Finance\Data;

use Spatie\LaravelData\Data;

/** A concluded appointment (or closed tab) going into the history. */
final class RecordRevenueData extends Data
{
    public function __construct(
        public readonly ?int $booking_request_id,
        public readonly string $date,
        public readonly string $time,
        public readonly string $client_name,
        public readonly string $service_name,
        public readonly int $price_in_cents,
        public readonly int $cost_in_cents,
        public readonly ?int $tab_id = null,
    ) {}
}

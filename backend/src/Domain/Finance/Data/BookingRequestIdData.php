<?php

declare(strict_types=1);

namespace Domain\Finance\Data;

use Spatie\LaravelData\Data;

/** Ledger lookup key: prefer tab_id when set, otherwise booking_request_id (legacy). */
final class BookingRequestIdData extends Data
{
    public function __construct(
        public readonly ?int $booking_request_id = null,
        public readonly ?int $tab_id = null,
    ) {}
}

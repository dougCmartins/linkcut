<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

final class CreateTabData extends Data
{
    public function __construct(
        public readonly string $date,
        public readonly ?int $booking_request_id = null,
        public readonly ?int $staff_id = null,
        public readonly ?string $client_name = null,
    ) {}
}

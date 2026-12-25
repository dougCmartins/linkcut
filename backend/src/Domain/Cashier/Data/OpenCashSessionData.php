<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Spatie\LaravelData\Data;

final class OpenCashSessionData extends Data
{
    public function __construct(
        public readonly int $opening_in_cents,
        public readonly ?string $note = null,
    ) {}
}

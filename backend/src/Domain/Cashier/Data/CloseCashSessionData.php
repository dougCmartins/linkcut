<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Spatie\LaravelData\Data;

final class CloseCashSessionData extends Data
{
    public function __construct(
        public readonly int $counted_in_cents,
        public readonly int $carry_over_in_cents = 0,
        public readonly ?string $closing_note = null,
    ) {}
}

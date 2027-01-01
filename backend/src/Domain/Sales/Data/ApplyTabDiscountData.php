<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

/** The discount of the whole tab, given either in cents or as a percent (1 to 100). Exactly one of the two. */
final class ApplyTabDiscountData extends Data
{
    public function __construct(
        public readonly int $tab_id,
        public readonly ?int $discount_in_cents = null,
        public readonly ?int $percent = null,
    ) {}
}

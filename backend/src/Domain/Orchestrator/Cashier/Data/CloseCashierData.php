<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\LessThanOrEqualTo;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/** `counted_in_cents` has no default: laravel-data skips the rules of a missing property that has one, "required" included. */
final class CloseCashierData extends Data
{
    public function __construct(
        /** R$ 0,00 … R$ 1.000.000,00 */
        #[Required, IntegerType, Between(0, 100_000_000)]
        public readonly int $counted_in_cents,
        /** What stays in the drawer for the next session; nothing when missing. */
        #[Nullable, IntegerType, Min(0), LessThanOrEqualTo('counted_in_cents')]
        public readonly ?int $carry_over_in_cents = null,
        #[Nullable, StringType, Max(120)]
        public readonly ?string $closing_note = null,
    ) {}
}

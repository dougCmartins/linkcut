<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Attributes\Validation\AfterOrEqual;
use Spatie\LaravelData\Attributes\Validation\BooleanType;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/**
 * Hours of a barber for a period (both dates inclusive). The period length (at most MAX_DAYS) and, for an open period,
 * the hours (opens_at and closes_at required, in order; the break both times or none, inside them) are checked by
 * CreateStaffHourOverride.
 */
final class CreateStaffHourOverrideData extends Data
{
    public const MAX_DAYS = 366;

    public function __construct(
        #[Required, DateFormat('Y-m-d')]
        public readonly string $starts_on,
        #[Required, DateFormat('Y-m-d'), AfterOrEqual('starts_on')]
        public readonly string $ends_on,
        #[Required, BooleanType]
        public readonly bool $is_open,
        #[Nullable, DateFormat('H:i')]
        public readonly ?string $opens_at = null,
        #[Nullable, DateFormat('H:i')]
        public readonly ?string $closes_at = null,
        #[Nullable, DateFormat('H:i')]
        public readonly ?string $break_starts_at = null,
        #[Nullable, DateFormat('H:i')]
        public readonly ?string $break_ends_at = null,
        #[Nullable, StringType, Max(200)]
        public readonly ?string $note = null,
    ) {}
}

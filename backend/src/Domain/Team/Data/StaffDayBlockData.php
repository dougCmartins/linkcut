<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

/** One block of a barber cut to one day ("H:i"); `multi_day` when the one-off block runs past that day. */
final class StaffDayBlockData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $starts_at,
        public readonly string $ends_at,
        public readonly ?string $note,
        public readonly bool $recurring,
        public readonly bool $multi_day,
    ) {}
}

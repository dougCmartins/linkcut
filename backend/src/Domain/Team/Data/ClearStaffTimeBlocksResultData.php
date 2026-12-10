<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

/** Outcome of a batch unblock: one-off blocks removed and weekly blocks left in place. */
final class ClearStaffTimeBlocksResultData extends Data
{
    public function __construct(
        public readonly int $removed,
        public readonly int $recurring_untouched,
    ) {}
}

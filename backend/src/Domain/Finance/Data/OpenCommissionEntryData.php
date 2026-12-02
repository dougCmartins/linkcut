<?php

declare(strict_types=1);

namespace Domain\Finance\Data;

use Spatie\LaravelData\Data;

/** A commission not yet in a closed period, with the unit it belongs to. */
final class OpenCommissionEntryData extends Data
{
    public function __construct(
        public readonly int $tenant_id,
        public readonly int $staff_id,
        public readonly string $date,
        public readonly int $amount_in_cents,
    ) {}
}

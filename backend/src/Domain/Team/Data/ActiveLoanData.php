<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

/** A current move (a loan, or a transfer for the manual return) with the units on each side. */
final class ActiveLoanData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $user_id,
        public readonly int $from_staff_id,
        public readonly int $from_tenant_id,
        public readonly int $to_staff_id,
        public readonly int $to_tenant_id,
        /** Empty for a transfer (no end date). */
        public readonly ?string $ends_on,
    ) {}
}

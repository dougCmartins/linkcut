<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Spatie\LaravelData\Data;

/**
 * `today` is the date in the unit timezone; the front never computes it. `unassigned` is the cash received on tabs
 * that no session holds yet; it is zero while no session is open, since only an open one can take it (R7).
 */
final class CashierData extends Data
{
    public function __construct(
        public readonly string $today,
        public readonly ?CashierSessionData $session,
        public readonly int $suggested_opening_in_cents,
        public readonly UnassignedCashData $unassigned,
    ) {}
}

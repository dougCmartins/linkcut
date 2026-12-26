<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** Cash sessions of a period, newest first, without their movements. `today` is the date in the unit timezone. */
final class CashierHistoryPageData extends Data
{
    /** @param DataCollection<int, CashierSessionData> $items */
    public function __construct(
        public readonly string $today,
        #[DataCollectionOf(CashierSessionData::class)]
        public readonly DataCollection $items,
        public readonly ?string $next_cursor,
    ) {}
}

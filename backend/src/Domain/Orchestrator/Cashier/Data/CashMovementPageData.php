<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** Movements of a period, newest first. `totals` (every kind of the whole period) comes only with the first slice. */
final class CashMovementPageData extends Data
{
    /**
     * @param  DataCollection<int, CashierMovementData>  $items
     * @param  DataCollection<int, CashKindTotalData>|null  $totals
     */
    public function __construct(
        #[DataCollectionOf(CashierMovementData::class)]
        public readonly DataCollection $items,
        #[DataCollectionOf(CashKindTotalData::class)]
        public readonly ?DataCollection $totals,
        public readonly ?string $next_cursor,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** Some movements of a period. `totals` comes only with the first slice; `next_cursor` is null at the end. */
final class CashMovementSliceData extends Data
{
    /**
     * @param  DataCollection<int, CashMovementData>  $items
     * @param  DataCollection<int, CashMovementKindTotalData>|null  $totals
     */
    public function __construct(
        #[DataCollectionOf(CashMovementData::class)]
        public readonly DataCollection $items,
        #[DataCollectionOf(CashMovementKindTotalData::class)]
        public readonly ?DataCollection $totals,
        public readonly ?string $next_cursor,
    ) {}
}

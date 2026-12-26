<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** Some sessions of a period, without their movements; `next_cursor` is null at the end. */
final class CashSessionSliceData extends Data
{
    /** @param DataCollection<int, CashSessionData> $items */
    public function __construct(
        #[DataCollectionOf(CashSessionData::class)]
        public readonly DataCollection $items,
        public readonly ?string $next_cursor,
    ) {}
}

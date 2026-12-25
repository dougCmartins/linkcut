<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

final class BookingIdsData extends Data
{
    /** @param list<int> $ids */
    public function __construct(public readonly array $ids) {}
}

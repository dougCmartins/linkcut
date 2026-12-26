<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Spatie\LaravelData\Data;

/** Inclusive period of business dates "Y-m-d", already validated by the caller. */
final class ListCashSessionsData extends Data
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly ?string $cursor = null,
    ) {}
}

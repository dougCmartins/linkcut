<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Domain\Cashier\Enums\CashMovementKind;
use Spatie\LaravelData\Data;

/** Inclusive period of dates "Y-m-d", already validated by the caller, and the kind to list (null: all). */
final class ListCashMovementsData extends Data
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly ?CashMovementKind $kind = null,
        public readonly ?string $cursor = null,
    ) {}
}

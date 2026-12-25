<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Domain\Cashier\Enums\CashMovementKind;
use Spatie\LaravelData\Data;

/** A movement already resolved by the caller: barber checked, expense created, date in the unit timezone. */
final class StoreCashMovementData extends Data
{
    public function __construct(
        public readonly CashMovementKind $kind,
        public readonly int $amount_in_cents,
        public readonly ?string $description,
        public readonly ?int $staff_id,
        public readonly ?int $one_off_expense_id,
        public readonly string $occurred_on,
        public readonly int $created_by,
    ) {}
}

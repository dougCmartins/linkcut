<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Domain\Cashier\Enums\CashMovementKind;
use Spatie\LaravelData\Data;

final class CashMovementData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $cash_session_id,
        public readonly CashMovementKind $kind,
        public readonly int $amount_in_cents,
        public readonly ?string $description,
        public readonly ?int $staff_id,
        public readonly ?int $one_off_expense_id,
        public readonly string $occurred_on,
        public readonly int $created_by,
        public readonly string $created_at,
    ) {}
}

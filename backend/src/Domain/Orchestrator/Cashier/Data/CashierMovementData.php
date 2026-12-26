<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Domain\Cashier\Enums\CashMovementKind;
use Spatie\LaravelData\Data;

final class CashierMovementData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly CashMovementKind $kind,
        public readonly int $amount_in_cents,
        public readonly ?string $description,
        public readonly ?int $staff_id,
        public readonly ?string $staff_name,
        public readonly string $occurred_on,
        public readonly string $created_at,
    ) {}
}

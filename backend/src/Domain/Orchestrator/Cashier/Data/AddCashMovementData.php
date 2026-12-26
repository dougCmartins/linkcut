<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Domain\Cashier\Enums\CashMovementKind;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\ProhibitedUnless;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/**
 * A movement typed by the owner: an expense needs a description, an advance (and only it) needs the barber.
 * No default values here: laravel-data skips the rules of a missing property that has one, "required_if" included.
 */
final class AddCashMovementData extends Data
{
    public function __construct(
        #[Required]
        public readonly CashMovementKind $kind,
        /** R$ 0,01 … R$ 100.000,00 */
        #[Required, IntegerType, Between(1, 10_000_000)]
        public readonly int $amount_in_cents,
        /** Same limit as the description of a one-off expense. */
        #[RequiredIf('kind', CashMovementKind::Expense), Nullable, StringType, Max(40)]
        public readonly ?string $description,
        #[RequiredIf('kind', CashMovementKind::Advance), ProhibitedUnless('kind', CashMovementKind::Advance), Nullable, IntegerType]
        public readonly ?int $staff_id,
    ) {}
}

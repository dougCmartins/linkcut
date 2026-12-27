<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Support\SliceCursor;
use Spatie\LaravelData\Attributes\MergeValidationRules;
use Spatie\LaravelData\Attributes\Validation\AfterOrEqual;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/** GET /cashier/movements?from&to&kind&cursor: up to 366 days; without "kind", every kind. */
#[MergeValidationRules]
final class CashMovementQueryData extends Data
{
    public function __construct(
        #[Required, DateFormat('Y-m-d')]
        public readonly string $from,
        #[Required, DateFormat('Y-m-d'), AfterOrEqual('from')]
        public readonly string $to,
        #[Nullable]
        public readonly ?CashMovementKind $kind = null,
        #[Nullable, StringType, Max(500)]
        public readonly ?string $cursor = null,
    ) {}

    /** @return array<string, list<object>> */
    public static function rules(ValidationContext $context): array
    {
        return [...CashierPeriodData::periodRules($context), 'cursor' => [new SliceCursor('occurred_on')]];
    }
}

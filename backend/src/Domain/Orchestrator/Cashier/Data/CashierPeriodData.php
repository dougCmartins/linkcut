<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Carbon\CarbonImmutable;
use Domain\Cashier\Support\SliceCursor;
use Domain\Finance\Support\PeriodWithinOneYear;
use Spatie\LaravelData\Attributes\MergeValidationRules;
use Spatie\LaravelData\Attributes\Validation\AfterOrEqual;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/** GET /cashier/sessions?from&to&cursor: up to 366 days; "cursor" (from the previous answer) asks for the next sessions. */
#[MergeValidationRules]
final class CashierPeriodData extends Data
{
    public function __construct(
        #[Required, DateFormat('Y-m-d')]
        public readonly string $from,
        #[Required, DateFormat('Y-m-d'), AfterOrEqual('from')]
        public readonly string $to,
        #[Nullable, StringType, Max(500)]
        public readonly ?string $cursor = null,
    ) {}

    /** @return array<string, list<object>> */
    public static function rules(ValidationContext $context): array
    {
        return [...self::periodRules($context), 'cursor' => [new SliceCursor('business_date')]];
    }

    /**
     * PeriodWithinOneYear throws on a date it cannot parse, so it only joins when both can be; DateFormat refuses the rest.
     *
     * @return array<string, list<object>>
     */
    public static function periodRules(ValidationContext $context): array
    {
        foreach (['from', 'to'] as $field) {
            $date = $context->payload[$field] ?? null;
            if (! is_string($date) || ! CarbonImmutable::canBeCreatedFromFormat($date, 'Y-m-d')) {
                return [];
            }
        }

        return ['to' => [new PeriodWithinOneYear]];
    }
}

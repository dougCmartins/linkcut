<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Carbon\CarbonImmutable;
use Closure;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Throwable;

/** Period of a batch unblock; at most 366 days between the two dates. */
final class ClearStaffTimeBlocksData extends Data
{
    public const MAX_DAYS = 366;

    public function __construct(
        #[Required, DateFormat('Y-m-d H:i')]
        public readonly string $starts_at,
        #[Required, DateFormat('Y-m-d H:i')]
        public readonly string $ends_at,
    ) {}

    /** @return array<string, list<string|Closure>> */
    public static function rules(ValidationContext $context): array
    {
        $startsAt = $context->payload['starts_at'] ?? null;

        return [
            'ends_at' => [
                'required',
                'date_format:Y-m-d H:i',
                'after:starts_at',
                function (string $attribute, mixed $value, Closure $fail) use ($startsAt): void {
                    try {
                        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', (string) $startsAt);
                        $end = CarbonImmutable::createFromFormat('Y-m-d H:i', (string) $value);
                    } catch (Throwable) {
                        return;
                    }

                    if ($start !== false && $end !== false && $end > $start->addDays(self::MAX_DAYS)) {
                        $fail('period_too_long');
                    }
                },
            ],
        ];
    }
}

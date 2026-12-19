<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Data;

use Spatie\LaravelData\Attributes\FromRouteParameter;
use Spatie\LaravelData\Attributes\Validation\AfterOrEqual;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Data;

/**
 * POST /schedule/series/{id}/cancel. Without dates: every occurrence from today on. `from_date` alone: from that day on
 * (a past day is allowed). `to_date` needs `from_date`; both ends are included.
 */
final class CancelSeriesData extends Data
{
    public function __construct(
        #[FromRouteParameter('id'), Required, IntegerType, Min(1)]
        public readonly int $id,
        #[Nullable, RequiredWith('to_date'), DateFormat('Y-m-d')]
        public readonly ?string $from_date,
        #[Nullable, DateFormat('Y-m-d'), AfterOrEqual('from_date')]
        public readonly ?string $to_date,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/** GET /schedule/clients?q= */
final class ClientSearchQueryData extends Data
{
    public function __construct(
        #[Required, StringType, Min(2), Max(60)]
        public readonly string $q,
    ) {}
}

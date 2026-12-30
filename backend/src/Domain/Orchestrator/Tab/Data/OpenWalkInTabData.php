<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/** A sale without an appointment. The client is optional; the professional is only needed to add a service. */
final class OpenWalkInTabData extends Data
{
    public function __construct(
        #[Nullable, StringType, Max(80)]
        public readonly ?string $client_name = null,
        #[Nullable, IntegerType, Min(1)]
        public readonly ?int $staff_id = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Data;

use Spatie\LaravelData\Attributes\Validation\Date;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Data;

/** GET /schedule/grid?date=YYYY-MM-DD (no date = the unit's today). A date that does not exist (2026-02-30) is a 422. */
final class AgendaGridQueryData extends Data
{
    public function __construct(
        #[Nullable, Date, DateFormat('Y-m-d')]
        public readonly ?string $date = null,
    ) {}
}

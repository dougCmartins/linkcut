<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Domain\Sales\Enums\TabStatus;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

/** GET /sales/tabs?status&date: the date only counts for closed tabs (default today); open ones come from any day. */
final class ListTabsQueryData extends Data
{
    public function __construct(
        #[Required]
        public readonly TabStatus $status,
        #[Nullable, DateFormat('Y-m-d')]
        public readonly ?string $date = null,
    ) {}
}

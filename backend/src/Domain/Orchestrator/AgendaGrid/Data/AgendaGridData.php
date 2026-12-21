<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** The agenda grid of one day: the day used and one column per barber. */
final class AgendaGridData extends Data
{
    /** @param DataCollection<int, AgendaColumnData> $columns */
    public function __construct(
        public readonly string $date,
        #[DataCollectionOf(AgendaColumnData::class)]
        public readonly DataCollection $columns,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Data;

use Spatie\LaravelData\Data;

/** A block cut to the grid day ("H:i"); `multi_day` warns that removing it removes the other days too. */
final class AgendaBlockData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $starts_at,
        public readonly string $ends_at,
        public readonly ?string $note,
        public readonly bool $recurring,
        public readonly bool $multi_day,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\BrandReport\Data;

use Spatie\LaravelData\Data;

final class BrandPersonUnitData extends Data
{
    public function __construct(
        public readonly int $unit_id,
        public readonly string $name,
        public readonly int $commission_in_cents,
    ) {}
}

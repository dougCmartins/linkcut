<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

final class StaffServicesData extends Data
{
    /** @param list<int> $service_ids */
    public function __construct(
        public readonly int $staff_id,
        public readonly string $name,
        public readonly array $service_ids,
    ) {}
}

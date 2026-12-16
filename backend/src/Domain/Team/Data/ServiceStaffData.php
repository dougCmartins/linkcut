<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

final class ServiceStaffData extends Data
{
    /** @param list<int> $staff_ids */
    public function __construct(
        public readonly int $service_id,
        public readonly array $staff_ids,
    ) {}
}

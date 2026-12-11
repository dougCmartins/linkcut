<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

final class StaffAccessData extends Data
{
    public function __construct(
        public readonly int $user_id,
        public readonly int $tenant_id,
    ) {}
}

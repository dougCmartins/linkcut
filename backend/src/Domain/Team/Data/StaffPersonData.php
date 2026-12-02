<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

/** Who a staff row is: the person (login) behind it and the name, whatever the unit. */
final class StaffPersonData extends Data
{
    public function __construct(
        public readonly int $staff_id,
        public readonly int $tenant_id,
        public readonly ?int $user_id,
        public readonly string $name,
    ) {}
}

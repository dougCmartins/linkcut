<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

/** An invite as exported for LGPD: never the token (only its hash is stored, and it is not exported either). */
final class StaffInviteData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $staff_id,
        public readonly string $email,
        public readonly string $expires_at,
        public readonly ?string $accepted_at,
        public readonly string $created_at,
    ) {}
}

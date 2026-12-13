<?php

declare(strict_types=1);

namespace Domain\Identity\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/** The signed-in user's current password and the new one (8 to 72 characters, as in the sign-up). */
final class UserPasswordChangeData extends Data
{
    public function __construct(
        #[Required, StringType, Max(72)]
        public readonly string $current_password,
        #[Required, StringType, Min(8), Max(72)]
        public readonly string $password,
    ) {}
}

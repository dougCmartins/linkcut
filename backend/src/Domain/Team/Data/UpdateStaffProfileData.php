<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Attributes\Validation\After;
use Spatie\LaravelData\Attributes\Validation\Before;
use Spatie\LaravelData\Attributes\Validation\Date;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/** A missing field is left as it is; null clears it. */
final class UpdateStaffProfileData extends Data
{
    public function __construct(
        #[Nullable, StringType, Regex('/^\+?[0-9]{10,15}$/')]
        public readonly string|Optional|null $phone = new Optional,
        #[Nullable, Date, DateFormat('Y-m-d'), Before('today'), After('1899-12-31')]
        public readonly string|Optional|null $birthday = new Optional,
    ) {}
}

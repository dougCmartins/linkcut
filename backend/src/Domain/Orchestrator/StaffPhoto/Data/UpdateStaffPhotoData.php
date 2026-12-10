<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Data;

use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

final class UpdateStaffPhotoData extends Data
{
    public function __construct(
        #[Required, IntegerType, Min(1)]
        public readonly int $id,
        #[Nullable, IntegerType, Min(1)]
        public readonly ?int $image_id,
    ) {}
}

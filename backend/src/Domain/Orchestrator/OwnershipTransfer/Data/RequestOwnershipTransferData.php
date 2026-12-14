<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Data;

use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class RequestOwnershipTransferData extends Data
{
    public function __construct(
        #[Required, IntegerType]
        public readonly int $to_user_id,
        #[Required, StringType, Max(72)]
        public readonly string $password,
    ) {}
}

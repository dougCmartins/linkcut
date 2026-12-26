<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class OpenCashierData extends Data
{
    public function __construct(
        /** R$ 0,00 … R$ 100.000,00 */
        #[Required, IntegerType, Between(0, 10_000_000)]
        public readonly int $opening_in_cents,
        #[Nullable, StringType, Max(120)]
        public readonly ?string $note = null,
    ) {}
}

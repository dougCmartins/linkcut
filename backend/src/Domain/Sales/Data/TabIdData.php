<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

final class TabIdData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly bool $lock = false,
    ) {}
}

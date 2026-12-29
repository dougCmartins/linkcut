<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Domain\Sales\Enums\TabItemKind;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

/** A product or a service to put on a tab. The quantity only counts for products: a service is always one. */
final class AddTabItemData extends Data
{
    public function __construct(
        #[Required, In([TabItemKind::Product->value, TabItemKind::Service->value])]
        public readonly TabItemKind $kind,
        #[Required, IntegerType, Min(1)]
        public readonly int $ref_id,
        #[IntegerType, Between(1, 99)]
        public readonly int $quantity = 1,
    ) {}
}

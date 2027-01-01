<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Domain\Orchestrator\Tab\Support\TipLineShape;
use Domain\Sales\Enums\TabItemKind;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * A product, a service or a tip to put on a tab. The quantity only counts for products: a service is always one and
 * so is a tip. A catalog line points at `ref_id` and takes its price from the catalog; a tip points at nothing and
 * brings the amount it is worth (AC39).
 */
final class AddTabItemData extends Data
{
    public function __construct(
        #[Required, In([TabItemKind::Product->value, TabItemKind::Service->value, TabItemKind::Tip->value])]
        public readonly TabItemKind $kind,
        #[Nullable, IntegerType, Min(1)]
        public readonly ?int $ref_id = null,
        #[IntegerType, Between(1, 99)]
        public readonly int $quantity = 1,
        /** The amount of a tip. A catalog line takes its price from the catalog and this field is ignored there. */
        #[Nullable, IntegerType, Min(1)]
        public readonly ?int $amount_in_cents = null,
    ) {}

    /** @return array<string, list<string|TipLineShape>> */
    public static function rules(ValidationContext $context): array
    {
        if (($context->payload['kind'] ?? null) !== TabItemKind::Tip->value) {
            return ['ref_id' => ['required', 'integer', 'min:1']];
        }

        return [
            'kind' => ['required', new TipLineShape],
            'ref_id' => ['nullable', 'integer'],
        ];
    }
}

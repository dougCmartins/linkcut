<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Domain\Sales\Enums\TabItemKind;
use Spatie\LaravelData\Data;

final class TabItemData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $tab_id,
        public readonly TabItemKind $kind,
        public readonly ?int $ref_id,
        public readonly string $name,
        public readonly int $quantity,
        public readonly int $list_price_in_cents,
        public readonly int $charged_in_cents,
        public readonly bool $is_courtesy,
        public readonly int $discount_in_cents,
        public readonly int $tab_discount_share_in_cents,
        public readonly int $cost_in_cents,
    ) {}
}

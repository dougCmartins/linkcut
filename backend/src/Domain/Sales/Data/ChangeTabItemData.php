<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

/**
 * One pricing change on one item: courtesy, item discount or item value. Exactly one of the three is given;
 * the three are different ways of saying what the line is worth, so they would overwrite each other.
 */
final class ChangeTabItemData extends Data
{
    public function __construct(
        public readonly int $tab_id,
        public readonly int $item_id,
        public readonly ?bool $is_courtesy = null,
        public readonly ?int $discount_in_cents = null,
        public readonly ?int $charged_in_cents = null,
    ) {}
}

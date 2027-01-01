<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

/**
 * Snapshot SealTab hands to Finance / Orchestrator after closing.
 *
 * `tab_discount_share_in_cents` is the part of the tab discount that fell on the line, and `charged_in_cents` is
 * what the line is worth before it: the commission base of a line is `charged - share` (the courtesy is already 0).
 *
 * @param  list<array{service_id: int, catalog_price_in_cents: int, charged_in_cents: int, tab_discount_share_in_cents: int, is_courtesy: bool, cost_in_cents: int, name: string}>  $service_lines
 */
final class TabClosingData extends Data
{
    public function __construct(
        public readonly TabData $tab,
        public readonly int $revenue_in_cents,
        public readonly int $cost_in_cents,
        public readonly ?int $staff_id,
        public readonly string $service_name,
        public readonly array $service_lines,
    ) {}
}

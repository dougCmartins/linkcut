<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Spatie\LaravelData\Data;

/**
 * Snapshot SealTab hands to Finance / Orchestrator after closing.
 *
 * @param  list<array{service_id: int, catalog_price_in_cents: int, charged_in_cents: int, cost_in_cents: int, name: string}>  $service_lines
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

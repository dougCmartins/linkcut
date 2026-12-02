<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CommissionReport\Data;

use Domain\Finance\Data\OpenCommissionEntryData;
use Spatie\LaravelData\Data;

/** "Filial anterior": what the barber earned at a unit they left, until that unit closes the period (read only). */
final class PreviousUnitCommissionData extends Data
{
    /** @param list<OpenCommissionEntryData> $entries */
    public function __construct(
        public readonly int $unit_id,
        public readonly string $unit_name,
        public readonly int $total_amount_in_cents,
        public readonly array $entries,
    ) {}
}

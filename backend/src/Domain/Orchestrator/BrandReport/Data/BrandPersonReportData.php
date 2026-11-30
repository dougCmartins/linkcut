<?php

declare(strict_types=1);

namespace Domain\Orchestrator\BrandReport\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/** One person's commission in the period: the total and the split by unit ("Filial A: R$ X · Filial B: R$ Y"). */
final class BrandPersonReportData extends Data
{
    /** @param list<BrandPersonUnitData> $units */
    public function __construct(
        public readonly ?int $user_id,
        public readonly string $name,
        public readonly int $commission_in_cents,
        #[DataCollectionOf(BrandPersonUnitData::class)]
        public readonly array $units,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Tenant\Data;

use Spatie\LaravelData\Data;

/** The brand a unit belongs to, with all its units. */
final class OrganizationSummaryData extends Data
{
    /** @param  list<OrganizationUnitData>  $units */
    public function __construct(
        public readonly OrganizationData $organization,
        public readonly array $units,
    ) {}
}

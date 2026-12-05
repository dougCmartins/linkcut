<?php

declare(strict_types=1);

namespace Domain\Finance\Actions;

use Domain\Finance\Data\CommissionEntryData;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Support\AssertOwner;
use Domain\Finance\Support\CommissionEntryMapper;

/** Every commission entry of the current unit (LGPD export). Owner only. */
final class ListAllCommissionEntries
{
    /** @return list<CommissionEntryData> */
    public function handle(): array
    {
        AssertOwner::handle();

        return CommissionEntry::query()
            ->orderBy('date')
            ->orderBy('id')
            ->get()
            ->map(fn (CommissionEntry $row): CommissionEntryData => CommissionEntryMapper::toData($row))
            ->all();
    }
}

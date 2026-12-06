<?php

declare(strict_types=1);

namespace Domain\Finance\Actions;

use Domain\Finance\Data\OpenCommissionEntryData;
use Domain\Finance\Models\CommissionEntry;

/**
 * Commissions of the given staff rows not yet in a closed period (`closing_id` empty), read across units on purpose:
 * a barber who moved still sees what they earned at the unit they left until it is closed (docs/decisoes/0003 P4).
 */
final class ListOpenCommissionEntries
{
    /**
     * @param  list<int>  $staffIds
     * @return list<OpenCommissionEntryData>
     */
    public function handle(array $staffIds): array
    {
        if ($staffIds === []) {
            return [];
        }

        return CommissionEntry::withoutTenantScope()
            ->whereIn('staff_id', $staffIds)
            ->whereNull('closing_id')
            ->orderBy('date')
            ->orderBy('id')
            ->get(['tenant_id', 'staff_id', 'date', 'amount_in_cents'])
            ->map(fn (CommissionEntry $entry): OpenCommissionEntryData => new OpenCommissionEntryData(
                tenant_id: (int) $entry->tenant_id,
                staff_id: (int) $entry->staff_id,
                date: substr((string) $entry->getRawOriginal('date'), 0, 10),
                amount_in_cents: (int) $entry->amount_in_cents,
            ))
            ->values()
            ->all();
    }
}

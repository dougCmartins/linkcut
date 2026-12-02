<?php

declare(strict_types=1);

namespace Domain\Finance\Actions;

use Domain\Finance\Data\CommissionEntryData;
use Domain\Finance\Models\CommissionEntry;

/** Every commission record of the current unit: rules, adjustments, closings and each earning (LGPD export, docs/decisoes/0001). */
final class ListAllCommissionRecords
{
    public function __construct(
        private readonly ListCommissionRules $listRules,
        private readonly ListCommissionAdjustments $listAdjustments,
        private readonly ListCommissionClosings $listClosings,
    ) {}

    /** @return array<string, list<mixed>> */
    public function handle(): array
    {
        $entries = CommissionEntry::query()->orderBy('date')->orderBy('id')->get()
            ->map(fn (CommissionEntry $row): CommissionEntryData => new CommissionEntryData(
                id: $row->id,
                booking_request_id: (int) $row->booking_request_id,
                staff_id: (int) $row->staff_id,
                date: (string) $row->date,
                base_in_cents: (int) $row->base_in_cents,
                percent: (int) $row->percent,
                adjustments: $row->adjustments_json ?? [],
                amount_in_cents: (int) $row->amount_in_cents,
                closing_id: $row->closing_id !== null ? (int) $row->closing_id : null,
            ));

        return [
            'rules' => array_map(fn ($rule): array => $rule->toArray(), $this->listRules->handle()),
            'adjustments' => array_map(fn ($adjustment): array => $adjustment->toArray(), $this->listAdjustments->handle()),
            'closings' => array_map(fn ($closing): array => $closing->toArray(), $this->listClosings->handle()),
            'entries' => $entries->map(fn (CommissionEntryData $entry): array => $entry->toArray())->values()->all(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Finance\Actions;

use Domain\Finance\Data\CommissionEntryData;
use Domain\Finance\Data\CommissionReportData;
use Domain\Finance\Data\CommissionReportQueryData;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Support\CommissionEntryMapper;

/**
 * Raw report by period (optional staff filter). Authorization lives in the Orchestrator presenter.
 */
final class ListCommissionReport
{
    public function handle(CommissionReportQueryData $query): CommissionReportData
    {
        $q = CommissionEntry::query()->betweenDates($query->from, $query->to)->orderBy('date')->orderBy('id');
        if ($query->staff_id !== null) {
            $q->where('staff_id', $query->staff_id);
        }

        $entries = $q->get()->map(fn (CommissionEntry $row): CommissionEntryData => CommissionEntryMapper::toData($row))->all();

        $total = array_sum(array_map(fn (CommissionEntryData $e): int => $e->amount_in_cents, $entries));

        return new CommissionReportData(
            from: $query->from,
            to: $query->to,
            total_amount_in_cents: $total,
            entries: $entries,
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\BrandReport\Actions;

use Domain\Finance\Data\PeriodData;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Orchestrator\BrandReport\Data\BrandPersonReportData;
use Domain\Orchestrator\BrandReport\Data\BrandPersonUnitData;
use Domain\Orchestrator\BrandReport\Data\BrandReportData;
use Domain\Orchestrator\BrandReport\Data\BrandTotalsData;
use Domain\Orchestrator\BrandReport\Data\BrandUnitReportData;
use Domain\Team\Actions\ListStaffPeople;
use Domain\Tenant\Models\Tenant;

/**
 * Revenue, history and commissions summed over every unit of one organization. This is the only place that reads
 * across tenants, on purpose: the organization id is given by the caller (already checked as the brand owner), and the
 * work is five queries however many units and barbers there are (grouped, never one query per unit or person).
 */
final class BuildBrandReport
{
    public function __construct(private readonly ListStaffPeople $listPeople) {}

    public function handle(int $organizationId, PeriodData $period): BrandReportData
    {
        $units = Tenant::query()
            ->where('organization_id', $organizationId)
            ->orderByDesc('is_main')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'is_main']);
        $unitIds = $units->pluck('id')->all();

        $revenue = RevenueEntry::withoutTenantScope()
            ->whereIn('tenant_id', $unitIds)
            ->betweenDates($period->from, $period->to)
            ->selectRaw('tenant_id, count(*) as entries, coalesce(sum(price_in_cents), 0) as total')
            ->groupBy('tenant_id')
            ->toBase()
            ->get()
            ->keyBy('tenant_id');
        $commissions = CommissionEntry::withoutTenantScope()
            ->whereIn('tenant_id', $unitIds)
            ->betweenDates($period->from, $period->to)
            ->selectRaw('tenant_id, coalesce(sum(amount_in_cents), 0) as total')
            ->groupBy('tenant_id')
            ->toBase()
            ->get()
            ->keyBy('tenant_id');

        // Per person (docs/decisoes/0003 P4): a barber who moved has a row per unit; their rows are joined by login.
        $byStaff = CommissionEntry::withoutTenantScope()
            ->whereIn('tenant_id', $unitIds)
            ->betweenDates($period->from, $period->to)
            ->selectRaw('staff_id, tenant_id, coalesce(sum(amount_in_cents), 0) as total')
            ->groupBy('staff_id', 'tenant_id')
            ->toBase()
            ->get();
        $people = $this->people($byStaff->all(), $units->pluck('name', 'id')->all());

        $rows = $units->map(function (Tenant $unit) use ($revenue, $commissions): BrandUnitReportData {
            return new BrandUnitReportData(
                unit_id: $unit->id,
                name: $unit->name,
                slug: $unit->slug,
                is_main: $unit->is_main,
                totals: BrandTotalsData::of(
                    (int) ($revenue[$unit->id]->total ?? 0),
                    (int) ($revenue[$unit->id]->entries ?? 0),
                    (int) ($commissions[$unit->id]->total ?? 0),
                ),
            );
        })->values()->all();

        return new BrandReportData(
            from: $period->from,
            to: $period->to,
            total: BrandTotalsData::of(
                array_sum(array_map(fn (BrandUnitReportData $row): int => $row->totals->revenue_in_cents, $rows)),
                array_sum(array_map(fn (BrandUnitReportData $row): int => $row->totals->count, $rows)),
                array_sum(array_map(fn (BrandUnitReportData $row): int => $row->totals->commission_in_cents, $rows)),
            ),
            units: $rows,
            people: $people,
        );
    }

    /**
     * @param  list<object{staff_id: int, tenant_id: int, total: int}>  $totals
     * @param  array<int, string>  $unitNames
     * @return list<BrandPersonReportData>
     */
    private function people(array $totals, array $unitNames): array
    {
        $staff = $this->listPeople->byIds(array_values(array_unique(array_map(fn (object $row): int => (int) $row->staff_id, $totals))));
        $people = [];
        foreach ($totals as $row) {
            $person = $staff[(int) $row->staff_id] ?? null;
            $key = $person?->user_id !== null ? 'user:'.$person->user_id : 'staff:'.$row->staff_id;
            $people[$key] ??= ['name' => $person?->name ?? '', 'user_id' => $person?->user_id, 'units' => []];
            $unitId = (int) $row->tenant_id;
            $people[$key]['units'][$unitId] = ($people[$key]['units'][$unitId] ?? 0) + (int) $row->total;
        }

        $result = array_map(fn (array $person): BrandPersonReportData => new BrandPersonReportData(
            user_id: $person['user_id'],
            name: $person['name'],
            commission_in_cents: array_sum($person['units']),
            units: array_map(
                fn (int $unitId, int $total): BrandPersonUnitData => new BrandPersonUnitData(unit_id: $unitId, name: $unitNames[$unitId] ?? '', commission_in_cents: $total),
                array_keys($person['units']),
                array_values($person['units']),
            ),
        ), array_values($people));
        usort($result, fn (BrandPersonReportData $a, BrandPersonReportData $b): int => [$b->commission_in_cents, $a->name] <=> [$a->commission_in_cents, $b->name]);

        return $result;
    }
}

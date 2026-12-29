<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabClosingData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Data\TabItemData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabEmptyException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Support\TabTotals;
use Illuminate\Support\Facades\Auth;

/**
 * Freezes the totals of a tab and closes it. Takes the tab id or, to save the reads, the tab the caller has just
 * read with a lock in this same transaction (CloseTab). With a staff id, the tab also changes to that professional,
 * in the same UPDATE.
 */
final class SealTab
{
    public function __construct(private readonly FindTab $findTab) {}

    public function handle(int|TabData $tab, ?int $staffId = null): TabClosingData
    {
        $tab = $tab instanceof TabData ? $tab : $this->findTab->handle(new TabIdData(id: $tab));
        if ($tab->items === []) {
            throw new TabEmptyException;
        }

        $sealed = $this->seal($tab, $staffId ?? $tab->staff_id);

        $serviceLines = [];
        $cost = 0;
        $names = [];
        foreach ($tab->items as $item) {
            if ($item->kind === TabItemKind::Service) {
                $serviceLines[] = [
                    'service_id' => $item->ref_id ?? 0,
                    'catalog_price_in_cents' => $item->list_price_in_cents,
                    'charged_in_cents' => $item->charged_in_cents,
                    'cost_in_cents' => $item->cost_in_cents,
                    'name' => $item->name,
                ];
                $cost += $item->cost_in_cents;
                $names[] = $item->name;
            } elseif ($item->kind === TabItemKind::Product) {
                $names[] = $item->name;
            }
        }

        return new TabClosingData(
            tab: $sealed,
            revenue_in_cents: $sealed->subtotal_in_cents - $sealed->discount_in_cents,
            cost_in_cents: $cost,
            staff_id: $sealed->staff_id,
            service_name: mb_substr(implode(', ', $names), 0, 60),
            service_lines: $serviceLines,
        );
    }

    /** One UPDATE, filtered by tenant; the sealed tab is built from what was written, without reading it again. */
    private function seal(TabData $tab, ?int $staffId): TabData
    {
        $totals = TabTotals::compute(array_map(static fn (TabItemData $item): array => [
            'kind' => $item->kind->value,
            'charged_in_cents' => $item->charged_in_cents,
        ], $tab->items), $tab->discount_in_cents);
        $closedAt = now();
        $closedBy = Auth::id() !== null ? (int) Auth::id() : null;

        $updated = Tab::query()->whereKey($tab->id)->update([
            'status' => TabStatus::Closed,
            'closed_at' => $closedAt,
            'closed_by' => $closedBy,
            'staff_id' => $staffId,
            ...$totals,
        ]);
        if ($updated === 0) {
            throw new TabNotFoundException;
        }

        return new TabData(
            id: $tab->id,
            status: TabStatus::Closed,
            date: $tab->date,
            client_name: $tab->client_name,
            staff_id: $staffId,
            booking_request_id: $tab->booking_request_id,
            discount_in_cents: $totals['discount_in_cents'],
            subtotal_in_cents: $totals['subtotal_in_cents'],
            tip_in_cents: $totals['tip_in_cents'],
            total_in_cents: $totals['total_in_cents'],
            paid_in_cents: $tab->paid_in_cents,
            items: $tab->items,
            payments: $tab->payments,
            closed_at: $closedAt->toIso8601String(),
            closed_by: $closedBy,
        );
    }
}

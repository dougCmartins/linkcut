<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabClosingData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabEmptyException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Sales\Support\TabTotals;
use Illuminate\Support\Facades\Auth;

final class SealTab
{
    public function handle(int $tabId): TabClosingData
    {
        $tab = Tab::query()->find($tabId) ?? throw new TabNotFoundException;
        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        if ($items->isEmpty()) {
            throw new TabEmptyException;
        }

        $rows = $items->map(fn (TabItem $item): array => [
            'kind' => $item->kind instanceof TabItemKind ? $item->kind->value : (string) $item->kind,
            'charged_in_cents' => (int) $item->charged_in_cents,
        ])->all();
        $totals = TabTotals::compute($rows, (int) $tab->discount_in_cents);

        $tab->fill([
            'status' => TabStatus::Closed,
            'closed_at' => now(),
            'closed_by' => Auth::id() !== null ? (int) Auth::id() : null,
            'discount_in_cents' => $totals['discount_in_cents'],
            'subtotal_in_cents' => $totals['subtotal_in_cents'],
            'tip_in_cents' => $totals['tip_in_cents'],
            'total_in_cents' => $totals['total_in_cents'],
        ]);
        $tab->save();

        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $tabData = TabData::fromModels($tab->fresh(), $items, $payments);

        $serviceLines = [];
        $cost = 0;
        $names = [];
        foreach ($items as $item) {
            $kind = $item->kind instanceof TabItemKind ? $item->kind : TabItemKind::from((string) $item->kind);
            if ($kind === TabItemKind::Service) {
                $serviceLines[] = [
                    'service_id' => (int) ($item->ref_id ?? 0),
                    'catalog_price_in_cents' => (int) $item->list_price_in_cents,
                    'charged_in_cents' => (int) $item->charged_in_cents,
                    'cost_in_cents' => (int) $item->cost_in_cents,
                    'name' => (string) $item->name,
                ];
                $cost += (int) $item->cost_in_cents;
                $names[] = (string) $item->name;
            } elseif ($kind === TabItemKind::Product) {
                $names[] = (string) $item->name;
            }
        }

        $serviceName = $names === [] ? '' : mb_substr(implode(', ', $names), 0, 60);

        return new TabClosingData(
            tab: $tabData,
            revenue_in_cents: $totals['subtotal_in_cents'] - $totals['discount_in_cents'],
            cost_in_cents: $cost,
            staff_id: $tab->staff_id !== null ? (int) $tab->staff_id : null,
            service_name: $serviceName,
            service_lines: $serviceLines,
        );
    }
}

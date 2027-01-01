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
use Domain\Sales\Models\TabItem;
use Domain\Sales\Support\TabTotals;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Support\Facades\Auth;

/**
 * Freezes the totals of a tab and closes it. Takes the tab id or, to save the reads, the tab the caller has just
 * read with a lock in this same transaction (CloseTab). With a staff id, the tab also changes to that professional,
 * in the same UPDATE.
 */
final class SealTab
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(int|TabData $tab, ?int $staffId = null): TabClosingData
    {
        $tab = $tab instanceof TabData ? $tab : $this->findTab->handle(new TabIdData(id: $tab));
        if ($tab->items === []) {
            throw new TabEmptyException;
        }

        $rows = array_map(static fn (TabItemData $item): array => [
            'kind' => $item->kind->value,
            'charged_in_cents' => $item->charged_in_cents,
        ], $tab->items);
        $items = $this->shareLines($tab->items, TabTotals::discountShares($rows, $tab->discount_in_cents));

        $sealed = $this->seal($tab, $staffId ?? $tab->staff_id, TabTotals::compute($rows, $tab->discount_in_cents), $items);
        $this->writeShares($items);

        $serviceLines = [];
        $cost = 0;
        $names = [];
        foreach ($items as $item) {
            if ($item->kind === TabItemKind::Service) {
                $serviceLines[] = [
                    'service_id' => $item->ref_id ?? 0,
                    'catalog_price_in_cents' => $item->list_price_in_cents,
                    'charged_in_cents' => $item->charged_in_cents,
                    'tab_discount_share_in_cents' => $item->tab_discount_share_in_cents,
                    'is_courtesy' => $item->is_courtesy,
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

    /**
     * The lines with their share of the tab discount.
     *
     * @param  list<TabItemData>  $items
     * @param  list<int>  $shares
     * @return list<TabItemData>
     */
    private function shareLines(array $items, array $shares): array
    {
        return array_map(static fn (TabItemData $item, int $share): TabItemData => new TabItemData(
            id: $item->id,
            tab_id: $item->tab_id,
            kind: $item->kind,
            ref_id: $item->ref_id,
            name: $item->name,
            quantity: $item->quantity,
            list_price_in_cents: $item->list_price_in_cents,
            charged_in_cents: $item->charged_in_cents,
            is_courtesy: $item->is_courtesy,
            discount_in_cents: $item->discount_in_cents,
            tab_discount_share_in_cents: $share,
            cost_in_cents: $item->cost_in_cents,
        ), $items, $shares);
    }

    /**
     * Freezes the split on the lines, in one statement whatever the number of lines: closing may not get more
     * expensive as items are added (ADR 0004). Nothing to write without a discount: the share of a new item is 0 and
     * reopening the tab zeroes it again (UnsealTab), so the usual closing costs no query here.
     *
     * The lines were read a moment ago (and under a lock, when a transaction closes the tab), so the conflict branch
     * always runs and only `tab_discount_share_in_cents` changes; the whole row goes along because an upsert may
     * insert, and it would insert the line just as it was read. Unlike the weekly hours
     * (Settings\UpdateScheduleSettings:53), `uniqueBy` here is no business key: inserting would mean bringing a
     * deleted line back.
     *
     * Two facts to know before touching this. MySQL ignores `uniqueBy` and takes any unique index
     * (MySqlGrammar::compileUpsert), while SQLite writes `on conflict ("id")` (SQLiteGrammar::compileUpsert): the two
     * only agree because `tab_items` has no unique index other than its primary key (migration
     * create_sales_tables, tab_items). A new unique index on this table breaks that agreement. And an upsert is an
     * INSERT: the TenantScope is a WHERE, so it does not reach here, and neither does the "updating" guard of
     * BelongsToTenant — the rows carry the tenant of the context and their ids come from a read already scoped to it
     * (TabItemPricingTest::test_the_discount_split_does_not_reach_another_tenant).
     *
     * @param  list<TabItemData>  $items
     */
    private function writeShares(array $items): void
    {
        $tenantId = $this->currentTenant->id();
        $rows = [];
        foreach ($items as $item) {
            if ($item->tab_discount_share_in_cents <= 0) {
                continue;
            }
            $rows[] = [
                'id' => $item->id,
                'tenant_id' => $tenantId,
                'tab_id' => $item->tab_id,
                'kind' => $item->kind->value,
                'ref_id' => $item->ref_id,
                'name' => $item->name,
                'quantity' => $item->quantity,
                'list_price_in_cents' => $item->list_price_in_cents,
                'charged_in_cents' => $item->charged_in_cents,
                'is_courtesy' => $item->is_courtesy,
                'discount_in_cents' => $item->discount_in_cents,
                'tab_discount_share_in_cents' => $item->tab_discount_share_in_cents,
                'cost_in_cents' => $item->cost_in_cents,
            ];
        }
        if ($rows === []) {
            return;
        }

        TabItem::query()->upsert($rows, uniqueBy: ['id'], update: ['tab_discount_share_in_cents']);
    }

    /**
     * One UPDATE, filtered by tenant; the sealed tab is built from what was written, without reading it again.
     *
     * @param  array{subtotal_in_cents: int, tip_in_cents: int, discount_in_cents: int, total_in_cents: int}  $totals
     * @param  list<TabItemData>  $items
     */
    private function seal(TabData $tab, ?int $staffId, array $totals, array $items): TabData
    {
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
            items: $items,
            payments: $tab->payments,
            closed_at: $closedAt->toIso8601String(),
            closed_by: $closedBy,
        );
    }
}

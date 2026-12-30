<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Carbon\CarbonImmutable;
use Closure;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;

/**
 * Tabs of the current unit with one status, newest first, with items and payments in batch (three queries).
 * With bounds, only the ones closed from `$closedFrom` (included) until `$closedUntil` (excluded).
 * `$allowedBookingIds` receives the appointments of those tabs and returns the ones to keep: the other tabs, walk-in
 * sales included, are left out before any item or payment is read.
 */
final class ListTabs
{
    /**
     * @param  (Closure(list<int>): list<int>)|null  $allowedBookingIds
     * @return list<TabData>
     */
    public function handle(
        TabStatus $status,
        ?CarbonImmutable $closedFrom = null,
        ?CarbonImmutable $closedUntil = null,
        ?Closure $allowedBookingIds = null,
    ): array {
        $tabs = Tab::query()
            ->where('status', $status)
            ->when($closedFrom !== null, fn ($query) => $query->where('closed_at', '>=', $closedFrom))
            ->when($closedUntil !== null, fn ($query) => $query->where('closed_at', '<', $closedUntil))
            ->orderByDesc('id')
            ->get();

        if ($allowedBookingIds !== null) {
            $allowed = $allowedBookingIds($tabs->pluck('booking_request_id')->whereNotNull()->values()->all());
            $tabs = $tabs->whereIn('booking_request_id', $allowed)->values();
        }

        return $tabs
            ->load([
                'items' => fn ($items) => $items->orderBy('id'),
                'payments' => fn ($payments) => $payments->orderBy('id'),
            ])
            ->map(static fn (Tab $tab): TabData => TabData::fromModels($tab, $tab->items, $tab->payments))
            ->all();
    }
}

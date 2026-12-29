<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Orchestrator\Tab\Data\ClosedTabData;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\SealTab;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Data\TabItemData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Schedule\Actions\MarkBookingRequestCompleted;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Models\BookingRequest;
use Illuminate\Support\Facades\DB;

/**
 * Closes a tab: concludes its appointment (a walk-in sale has none), seals the totals and writes the ledger, all or
 * nothing. Idempotent: a closed tab comes back with the same values and nothing is written.
 * The caller checks who may close it.
 */
final class CloseTab
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly MarkBookingRequestCompleted $markCompleted,
        private readonly SealTab $sealTab,
        private readonly RecordTabLedger $recordLedger,
    ) {}

    public function handle(TabIdData $id): ClosedTabData
    {
        return DB::transaction(function () use ($id): ClosedTabData {
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            if ($tab->status === TabStatus::Closed) {
                return $this->alreadyClosed($tab);
            }

            $request = $tab->booking_request_id !== null
                ? $this->markCompleted->handle(new BookingRequestIdData(id: $tab->booking_request_id))
                : null;
            // The appointment may have been passed to another barber after the tab was opened: the tab follows it.
            $closing = $this->sealTab->handle($tab, $request?->staff_id);
            $this->recordLedger->handle($closing, $request);

            return new ClosedTabData(
                tab: $closing->tab,
                revenue_in_cents: $closing->revenue_in_cents,
                cost_in_cents: $closing->cost_in_cents,
                request: $request,
                already_closed: false,
            );
        });
    }

    private function alreadyClosed(TabData $tab): ClosedTabData
    {
        $booking = $tab->booking_request_id !== null ? BookingRequest::query()->find($tab->booking_request_id) : null;
        $serviceItems = array_filter($tab->items, static fn (TabItemData $item): bool => $item->kind === TabItemKind::Service);

        return new ClosedTabData(
            tab: $tab,
            revenue_in_cents: $tab->subtotal_in_cents - $tab->discount_in_cents,
            cost_in_cents: array_sum(array_map(static fn (TabItemData $item): int => $item->cost_in_cents, $serviceItems)),
            request: $booking !== null ? BookingRequestData::from($booking) : null,
            already_closed: true,
        );
    }
}

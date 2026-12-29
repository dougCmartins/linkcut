<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Carbon\CarbonImmutable;
use Domain\Finance\Actions\AssertAppointmentNotInClosedPeriod;
use Domain\Finance\Actions\RemoveCommissionEntry;
use Domain\Finance\Actions\RemoveServiceRevenue;
use Domain\Finance\Data\BookingRequestIdData as LedgerKeyData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\FindTabBookingId;
use Domain\Sales\Actions\UnsealTab;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabStatus;
use Domain\Schedule\Actions\ReopenBookingRequest;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Exceptions\InvalidStatusTransitionException;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Undo of CloseTab: owner only; blocked while the commission period is closed. The ledger rows go away and the tab
 * is open again with its items and payments. Returns the appointment, or null for a walk-in sale.
 */
final class ReopenTab
{
    public function __construct(
        private readonly FindTabBookingId $findBookingId,
        private readonly FindTab $findTab,
        private readonly AssertAppointmentNotInClosedPeriod $assertNotClosed,
        private readonly ReopenBookingRequest $reopenBooking,
        private readonly RemoveServiceRevenue $removeRevenue,
        private readonly RemoveCommissionEntry $removeCommission,
        private readonly UnsealTab $unsealTab,
        private readonly TenantClock $clock,
    ) {}

    public function handle(TabIdData $id): ?BookingRequestData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        // The appointment of a tab never changes, so it is read before the transaction: the first read inside it is a lock.
        $bookingId = $this->findBookingId->handle($id);

        return DB::transaction(function () use ($id, $bookingId): ?BookingRequestData {
            // Same lock order as "Concluir" (appointment, then tab), so the two cannot deadlock.
            if ($bookingId !== null) {
                BookingRequest::query()->lockForUpdate()->find($bookingId);
            }
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            if ($tab->status !== TabStatus::Closed) {
                throw new InvalidStatusTransitionException;
            }
            $this->assertNotClosed->handle((int) $bookingId, $this->ledgerDate($tab), $tab->id);

            $request = $bookingId !== null
                ? $this->reopenBooking->handle(new BookingRequestIdData(id: $bookingId))
                : null;
            $ledgerKey = new LedgerKeyData(booking_request_id: $bookingId, tab_id: $tab->id);
            $this->removeRevenue->handle($ledgerKey);
            $this->removeCommission->handle($ledgerKey);
            $this->unsealTab->handle($tab->id);

            return $request;
        });
    }

    /** The day of the ledger rows: a walk-in sale is dated when it closes, which may be days after it was opened. */
    private function ledgerDate(TabData $tab): string
    {
        if ($tab->booking_request_id !== null || $tab->closed_at === null) {
            return $tab->date;
        }

        return CarbonImmutable::parse($tab->closed_at)->setTimezone($this->clock->now()->getTimezone())->toDateString();
    }
}

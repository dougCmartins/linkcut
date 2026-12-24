<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Finance\Actions\AssertAppointmentNotInClosedPeriod;
use Domain\Finance\Actions\RemoveCommissionEntry;
use Domain\Finance\Actions\RemoveServiceRevenue;
use Domain\Finance\Data\BookingRequestIdData as LedgerKeyData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\UnsealTab;
use Domain\Sales\Data\TabIdData;
use Domain\Schedule\Actions\ReopenBookingRequest;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Undo of CloseTab: owner only; blocked while the commission period is closed. The ledger rows go away and the tab
 * is open again with its items and payments.
 */
final class ReopenTab
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly AssertAppointmentNotInClosedPeriod $assertNotClosed,
        private readonly ReopenBookingRequest $reopenBooking,
        private readonly RemoveServiceRevenue $removeRevenue,
        private readonly RemoveCommissionEntry $removeCommission,
        private readonly UnsealTab $unsealTab,
    ) {}

    public function handle(TabIdData $id): ?BookingRequestData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        return DB::transaction(function () use ($id): BookingRequestData {
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            $bookingId = (int) $tab->booking_request_id;
            $this->assertNotClosed->handle($bookingId, $tab->date, $tab->id);

            $request = $this->reopenBooking->handle(new BookingRequestIdData(id: $bookingId));
            $ledgerKey = new LedgerKeyData(booking_request_id: $bookingId, tab_id: $tab->id);
            $this->removeRevenue->handle($ledgerKey);
            $this->removeCommission->handle($ledgerKey);
            $this->unsealTab->handle($tab->id);

            return $request;
        });
    }
}

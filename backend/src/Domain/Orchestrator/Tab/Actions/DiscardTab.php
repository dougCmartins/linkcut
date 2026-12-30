<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Cashier\Actions\AssertCashSessionsOpen;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Sales\Actions\DeleteTab;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\FindTabBookingId;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Data\TabPaymentData;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Owner only: throws away an open tab with its items and payments. An open tab has no ledger rows, so no revenue or
 * commission changes; the appointment stays as it is and gets a new tab when it is concluded. Cash already counted in
 * a closed cash session goes away with the tab, so the register has to be reopened first (ADR 0005, item 3).
 */
final class DiscardTab
{
    public function __construct(
        private readonly FindTabBookingId $findBookingId,
        private readonly FindTab $findTab,
        private readonly DeleteTab $deleteTab,
        private readonly AssertCashSessionsOpen $assertCashSessionsOpen,
    ) {}

    public function handle(TabIdData $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        $bookingId = $this->findBookingId->handle($id);

        DB::transaction(function () use ($id, $bookingId): void {
            // Same lock order as "Concluir" (appointment, then tab), so the two cannot deadlock.
            if ($bookingId !== null) {
                BookingRequest::query()->lockForUpdate()->find($bookingId);
            }
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            // The payments come from the read above: the cash sessions are only looked up when one of them has a session.
            $this->assertCashSessionsOpen->handle($this->cashSessionsOf($tab));
            $this->deleteTab->handle($tab->id);
        });
    }

    /** @return list<int> the cash sessions of the payments of the tab, each one once */
    private function cashSessionsOf(TabData $tab): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (TabPaymentData $payment): ?int => $payment->cash_session_id, $tab->payments),
            static fn (?int $cashSessionId): bool => $cashSessionId !== null,
        )));
    }
}

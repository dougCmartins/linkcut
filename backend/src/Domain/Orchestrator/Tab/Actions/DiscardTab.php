<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Sales\Actions\DeleteTab;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\FindTabBookingId;
use Domain\Sales\Data\TabIdData;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Owner only: throws away an open tab with its items and payments. An open tab has no ledger rows, so no revenue or
 * commission changes; the appointment stays as it is and gets a new tab when it is concluded.
 */
final class DiscardTab
{
    public function __construct(
        private readonly FindTabBookingId $findBookingId,
        private readonly FindTab $findTab,
        private readonly DeleteTab $deleteTab,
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
            $this->deleteTab->handle($tab->id);
        });
    }
}

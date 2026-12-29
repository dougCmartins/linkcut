<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffAgenda\Actions\AssertCanActOnBooking;
use Domain\Sales\Data\TabData;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Exceptions\BookingForbiddenException;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;

/**
 * The owner acts on any tab of the unit; a barber only on the tab of an appointment that is theirs now (the current
 * barber of the appointment, not the one saved in the tab): any other is "not found". A walk-in sale is owner only (D10).
 */
final class AssertCanManageTab
{
    public function __construct(private readonly AssertCanActOnBooking $assertCanActOnBooking) {}

    public function handle(TabData $tab): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user?->role === UserRole::Owner) {
            return;
        }
        if ($tab->booking_request_id === null) {
            throw new OwnerRequiredException;
        }

        try {
            $this->assertCanActOnBooking->handle(new BookingRequestIdData(id: $tab->booking_request_id));
        } catch (BookingForbiddenException|BookingRequestNotFoundException) {
            throw new TabNotFoundException;
        }
    }
}

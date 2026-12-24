<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CompleteAppointment\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\CompleteAppointment\Data\CompletedAppointmentData;
use Domain\Orchestrator\Tab\Actions\CloseTab;
use Domain\Orchestrator\Tab\Actions\OpenTabForBooking;
use Domain\Sales\Data\TabIdData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Exceptions\BookingForbiddenException;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Exceptions\InvalidStatusTransitionException;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Actions\FindStaffByUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * "Concluir atendimento": barber completes own appointments of the day; owner completes any.
 * The money goes through the tab (decision 0012): it is opened, or reused, and closed in the same transaction.
 */
final class CompleteAppointment
{
    public function __construct(
        private readonly OpenTabForBooking $openTab,
        private readonly CloseTab $closeTab,
        private readonly FindStaffByUser $findStaffByUser,
    ) {}

    public function handle(BookingRequestIdData $id): CompletedAppointmentData
    {
        return DB::transaction(function () use ($id): CompletedAppointmentData {
            // The row lock serializes two "Concluir" at once: the second one finds the tab already closed.
            $booking = BookingRequest::query()->lockForUpdate()->find($id->id) ?? throw new BookingRequestNotFoundException;
            $this->assertCanManage((int) $booking->staff_id);

            $tab = $this->openTab->handle($id);
            $closed = $this->closeTab->handle(new TabIdData(id: $tab->id));
            if ($closed->already_closed || $closed->request === null) {
                throw new InvalidStatusTransitionException;
            }

            return new CompletedAppointmentData(
                request: $closed->request,
                price_in_cents: $closed->revenue_in_cents,
                cost_in_cents: $closed->cost_in_cents,
            );
        });
    }

    private function assertCanManage(int $staffId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            throw new BookingForbiddenException;
        }
        if ($user->role === UserRole::Owner) {
            return;
        }
        $own = $this->findStaffByUser->handle($user->id);
        if ($own === null || $own->id !== $staffId) {
            throw new BookingForbiddenException;
        }
    }
}

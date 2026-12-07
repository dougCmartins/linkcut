<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffAgenda\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Exceptions\BookingForbiddenException;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Actions\FindStaffByUser;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Support\Facades\Auth;

/** Answering a request is for its barber (or the owner): the "see unit agenda" key is read-only. */
final class AssertCanActOnBooking
{
    public function __construct(
        private readonly FindStaffByUser $findStaffByUser,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(BookingRequestIdData $id): void
    {
        $booking = BookingRequest::query()->find($id->id) ?? throw new BookingRequestNotFoundException;

        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            throw new BookingForbiddenException;
        }
        if ($user->role === UserRole::Owner) {
            return;
        }

        $own = $this->findStaffByUser->handle($user->id);
        if ($own === null || $own->tenant_id !== $this->currentTenant->id() || $own->id !== (int) $booking->staff_id) {
            throw new BookingForbiddenException;
        }
    }
}

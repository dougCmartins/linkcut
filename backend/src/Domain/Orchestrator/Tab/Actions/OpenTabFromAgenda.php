<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Orchestrator\StaffAgenda\Actions\AssertCanActOnBooking;
use Domain\Orchestrator\Tab\Data\OpenedTabData;
use Domain\Sales\Actions\FindTabForBooking;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Exceptions\InvalidStatusTransitionException;
use Domain\Schedule\Models\BookingRequest;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\DB;

/**
 * Opens the tab of an appointment before it is concluded, or returns the one it already has. Same condition as
 * "Concluir": a confirmed appointment of today (tenant timezone).
 */
final class OpenTabFromAgenda
{
    public function __construct(
        private readonly AssertCanActOnBooking $assertCanActOnBooking,
        private readonly FindTabForBooking $findTab,
        private readonly OpenTabForBooking $openTab,
        private readonly TenantClock $clock,
    ) {}

    public function handle(BookingRequestIdData $id): OpenedTabData
    {
        return DB::transaction(function () use ($id): OpenedTabData {
            // The row lock serializes two taps at once: the second one finds the tab of the first.
            $booking = BookingRequest::query()->lockForUpdate()->find($id->id) ?? throw new BookingRequestNotFoundException;
            $this->assertCanActOnBooking->handle($id);
            if ($booking->status !== BookingStatus::Confirmed || $booking->date !== $this->clock->today()->toDateString()) {
                throw new InvalidStatusTransitionException;
            }

            $existing = $this->findTab->handle($id->id);

            return new OpenedTabData(
                tab: $existing ?? $this->openTab->handle($id),
                already_existed: $existing !== null,
            );
        });
    }
}

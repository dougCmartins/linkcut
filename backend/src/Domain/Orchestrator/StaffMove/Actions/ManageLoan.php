<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffMove\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffMove\Exceptions\StaffHasUpcomingAppointmentsException;
use Domain\Schedule\Actions\ListUpcomingStaffBookings;
use Domain\Schedule\Data\StaffBookingsQueryData;
use Domain\Team\Actions\ExtendLoan;
use Domain\Team\Actions\MakeLoanPermanent;
use Domain\Team\Actions\ShowActiveLoan;
use Domain\Team\Actions\ShowReturnableMove;
use Domain\Team\Data\ActiveLoanData;
use Domain\Team\Data\StaffMoveData;
use Domain\Team\Data\StaffMoveIdData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\Auth;

/**
 * "Estender", "Encerrar agora" and "Tornar definitivo" on an active loan of the owner's brand (docs/decisoes/0003 P2),
 * and "Retornar" on a transfer (owner, 30/11).
 */
final class ManageLoan
{
    public function __construct(
        private readonly ShowActiveLoan $showLoan,
        private readonly ShowReturnableMove $showReturnable,
        private readonly ExtendLoan $extendLoan,
        private readonly MakeLoanPermanent $makePermanent,
        private readonly ReturnFromLoan $returnFromLoan,
        private readonly CurrentTenant $currentTenant,
        private readonly TenantClock $clock,
        private readonly ListUpcomingStaffBookings $listUpcoming,
    ) {}

    public function extend(int $moveId, string $endsOn): StaffMoveData
    {
        $loan = $this->loan($moveId);
        $today = $this->currentTenant->run($loan->to_tenant_id, fn (): string => $this->clock->today()->toDateString());

        // An invalid date keeps its own error first (ExtendLoan validates it again); only a valid one meets the origin guard.
        if ($endsOn > $today && $endsOn > (string) $loan->ends_on) {
            $this->refuseOriginBookings($loan, $endsOn);
        }

        return $this->extendLoan->handle($loan, $endsOn, $today);
    }

    public function end(int $moveId): StaffMoveData
    {
        return $this->returnFromLoan->handle($this->loan($moveId), $this->owner()->id);
    }

    /** "Retornar" (owner, 30/11): a transfer has no end date, so the owner brings the barber back with one click. */
    public function returnBack(int $moveId): StaffMoveData
    {
        $move = $this->showReturnable->handle(new StaffMoveIdData(id: $moveId, organization_id: (int) $this->owner()->organization_id));

        return $this->returnFromLoan->handle($move, $this->owner()->id);
    }

    public function makePermanent(int $moveId): StaffMoveData
    {
        $loan = $this->loan($moveId);
        $this->refuseOriginBookings($loan, null);

        return $this->makePermanent->handle($loan, $this->owner()->id);
    }

    /** The origin row is offered again after the loan (decision 0009): refuse while it has bookings up to `$until` (null = any). */
    private function refuseOriginBookings(ActiveLoanData $loan, ?string $until): void
    {
        $upcoming = $this->currentTenant->run($loan->from_tenant_id, fn (): array => $this->listUpcoming->handle(new StaffBookingsQueryData(staff_id: $loan->from_staff_id, until: $until)));
        if ($upcoming !== []) {
            throw new StaffHasUpcomingAppointmentsException($upcoming);
        }
    }

    private function loan(int $moveId): ActiveLoanData
    {
        return $this->showLoan->handle(new StaffMoveIdData(id: $moveId, organization_id: (int) $this->owner()->organization_id));
    }

    private function owner(): User
    {
        $user = Auth::user();
        if (! $user instanceof User || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        return $user;
    }
}

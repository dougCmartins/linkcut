<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffMove\Actions;

use Carbon\CarbonImmutable;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffMove\Exceptions\StaffHasUpcomingAppointmentsException;
use Domain\Orchestrator\StaffMove\Notifications\LoanReturnedNotification;
use Domain\Team\Actions\ListDueLoans;
use Domain\Team\Actions\ListStaffPeople;
use Domain\Team\Actions\ShowActiveLoan;
use Domain\Team\Data\ActiveLoanData;
use Domain\Team\Data\StaffMoveIdData;
use Domain\Tenant\Actions\ListTenantsByIds;
use Domain\Tenant\Actions\ShowOrganizationOwnerId;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Context\TenantClock;
use Domain\Tenant\Data\TenantData;
use Domain\Tenant\Data\TenantIdsData;
use Illuminate\Support\Facades\Log;

/**
 * Daily: brings back every barber whose loan ended (the day after `ends_on`, in the destination's local time).
 * The owner gets an e-mail for each barber who came back (owner, 30/11).
 * Idempotent: an ended loan is no longer listed. A loan with bookings still to attend is left as it is and logged.
 */
final class EndDueLoans
{
    public function __construct(
        private readonly ListDueLoans $listDueLoans,
        private readonly ShowActiveLoan $showLoan,
        private readonly ReturnFromLoan $returnFromLoan,
        private readonly CurrentTenant $currentTenant,
        private readonly TenantClock $clock,
        private readonly ShowOrganizationOwnerId $showOwnerId,
        private readonly ListStaffPeople $listPeople,
        private readonly ListTenantsByIds $listTenants,
    ) {}

    public function handle(): int
    {
        $ended = 0;
        // Candidates by the UTC day after tomorrow (a superset); each one is checked against its own local day.
        foreach ($this->listDueLoans->handle(now()->addDays(2)->toDateString()) as $candidate) {
            $loan = $this->showLoan->handle(new StaffMoveIdData(id: $candidate['id'], organization_id: $candidate['organization_id']));
            $today = $this->currentTenant->run($loan->to_tenant_id, fn (): string => $this->clock->today()->toDateString());
            if ((string) $loan->ends_on >= $today) {
                continue;
            }
            try {
                $this->returnFromLoan->handle($loan, null);
                $ended++;
                $this->tellTheOwner($candidate['organization_id'], $loan);
            } catch (StaffHasUpcomingAppointmentsException) {
                Log::warning('team_loan_not_ended_upcoming_appointments', ['move_id' => $loan->id]);
            }
        }

        return $ended;
    }

    /** The owner was told in the move form it would happen; now it did (owner, 30/11). */
    private function tellTheOwner(int $organizationId, ActiveLoanData $loan): void
    {
        $ownerId = $this->showOwnerId->handle($organizationId);
        $barber = $this->listPeople->byIds([$loan->to_staff_id])[$loan->to_staff_id] ?? null;
        $origin = collect($this->listTenants->handle(new TenantIdsData(ids: [$loan->from_tenant_id]))->all())->first();
        if ($ownerId === null || $barber === null || ! $origin instanceof TenantData) {
            return;
        }
        $lastDay = CarbonImmutable::parse((string) $loan->ends_on)->format('d/m');
        User::query()->find($ownerId)?->notify(new LoanReturnedNotification($barber->name, $origin->name, $lastDay));
    }
}

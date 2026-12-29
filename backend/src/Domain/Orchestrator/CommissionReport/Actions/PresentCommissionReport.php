<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CommissionReport\Actions;

use Domain\Finance\Actions\ListCommissionReport;
use Domain\Finance\Data\CommissionEntryData;
use Domain\Finance\Data\CommissionReportData;
use Domain\Finance\Data\CommissionReportQueryData;
use Domain\Finance\Exceptions\CommissionForbiddenException;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Team\Actions\FindStaffByUser;
use Domain\Team\Actions\FindStaffPermissionsForUser;
use Domain\Team\Enums\CommissionView;
use Illuminate\Support\Facades\Auth;

/**
 * Owner sees any staff. A barber sees their own entries as the owner chose: nothing, only the final value, or
 * everything (base, percent and discounts).
 */
final class PresentCommissionReport
{
    public function __construct(
        private readonly ListCommissionReport $list,
        private readonly FindStaffByUser $findStaff,
        private readonly FindStaffPermissionsForUser $findPermissions,
    ) {}

    public function handle(CommissionReportQueryData $query): CommissionReportData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            throw new CommissionForbiddenException;
        }

        if ($user->role === UserRole::Owner) {
            return $this->list->handle($query);
        }

        $permissions = $this->findPermissions->handle($user->id);
        if ($permissions === null || ! $permissions->see_own_commission) {
            throw new CommissionForbiddenException;
        }

        $staff = $this->findStaff->handle($user->id);
        if ($staff === null) {
            throw new CommissionForbiddenException;
        }

        if ($query->staff_id !== null && $query->staff_id !== $staff->id) {
            throw new CommissionForbiddenException;
        }

        $report = $this->list->handle(new CommissionReportQueryData(
            from: $query->from,
            to: $query->to,
            staff_id: $staff->id,
        ));

        // What the barber sees of it is the owner's choice (30/11): "full" keeps every line; "final" keeps what they get,
        // without the breakdown of the discounts (material, costs).
        if ($permissions->commissionView() === CommissionView::Full) {
            return $report;
        }

        return new CommissionReportData(
            from: $report->from,
            to: $report->to,
            total_amount_in_cents: $report->total_amount_in_cents,
            entries: array_map(fn (CommissionEntryData $entry): CommissionEntryData => new CommissionEntryData(
                id: $entry->id,
                booking_request_id: $entry->booking_request_id,
                staff_id: $entry->staff_id,
                date: $entry->date,
                base_in_cents: $entry->base_in_cents,
                percent: $entry->percent,
                adjustments: [],
                amount_in_cents: $entry->amount_in_cents,
                closing_id: $entry->closing_id,
                tab_id: $entry->tab_id,
            ), $report->entries),
        );
    }
}

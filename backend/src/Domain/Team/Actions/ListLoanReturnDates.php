<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Enums\StaffMoveKind;
use Domain\Team\Enums\StaffMoveStatus;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffMove;

/**
 * The last day of the loan of each barber of this unit who is lent out (origin row switched off): the public agenda
 * offers them again only after it (docs/decisoes/0009). One query for any number of barbers, tenant-scoped through
 * Staff; a barber who is not lent out is simply absent.
 */
final class ListLoanReturnDates
{
    /**
     * @param  list<int>  $staffIds
     * @return array<int, string> staff id => last day of the loan (Y-m-d)
     */
    public function handle(array $staffIds): array
    {
        if ($staffIds === []) {
            return [];
        }

        return Staff::query()
            ->whereIn('staff.id', $staffIds)
            ->lentOut()
            ->addSelect([
                'staff.id',
                'loan_ends_on' => StaffMove::query()->select('ends_on')
                    ->whereColumn('staff_moves.from_staff_id', 'staff.id')
                    ->where('kind', StaffMoveKind::Loan)
                    ->where('status', StaffMoveStatus::Active)
                    ->latest('id')->limit(1),
            ])
            ->get()
            ->filter(fn (Staff $staff): bool => $staff->getAttribute('loan_ends_on') !== null)
            ->mapWithKeys(fn (Staff $staff): array => [(int) $staff->id => substr((string) $staff->getAttribute('loan_ends_on'), 0, 10)])
            ->all();
    }
}

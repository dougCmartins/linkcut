<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\ActiveLoanData;
use Domain\Team\Data\StaffMoveIdData;
use Domain\Team\Enums\StaffMoveStatus;
use Domain\Team\Exceptions\StaffMoveNotFoundException;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffMove;

/**
 * A current move the owner can undo with "Retornar" (owner, 30/11): a transfer, or a loan made permanent, still in
 * place. Anything else (ended, other brand): 404. Loans keep their own "Encerrar agora".
 */
final class ShowReturnableMove
{
    public function handle(StaffMoveIdData $data): ActiveLoanData
    {
        $move = StaffMove::query()
            ->whereKey($data->id)
            ->where('organization_id', $data->organization_id)
            ->whereIn('status', [StaffMoveStatus::Active, StaffMoveStatus::MadePermanent])
            ->whereNull('ends_on')
            ->first() ?? throw new StaffMoveNotFoundException;
        $tenants = Staff::withoutTenantScope()->whereKey([$move->from_staff_id, $move->to_staff_id])->pluck('tenant_id', 'id');

        return new ActiveLoanData(
            id: $move->id,
            user_id: (int) $move->user_id,
            from_staff_id: (int) $move->from_staff_id,
            from_tenant_id: (int) $tenants[$move->from_staff_id],
            to_staff_id: (int) $move->to_staff_id,
            to_tenant_id: (int) $tenants[$move->to_staff_id],
            ends_on: null,
        );
    }
}

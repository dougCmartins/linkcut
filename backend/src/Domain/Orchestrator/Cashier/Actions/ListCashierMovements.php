<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Actions;

use Domain\Cashier\Actions\ListCashMovements;
use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashMovementKindTotalData;
use Domain\Cashier\Data\ListCashMovementsData;
use Domain\Orchestrator\Cashier\Data\CashierMovementData;
use Domain\Orchestrator\Cashier\Data\CashKindTotalData;
use Domain\Orchestrator\Cashier\Data\CashMovementPageData;
use Domain\Orchestrator\Cashier\Data\CashMovementQueryData;
use Domain\Team\Actions\ListStaffNames;
use Spatie\LaravelData\DataCollection;

/** The movements of a period, across sessions, with the names of the barbers read once per slice. */
final class ListCashierMovements
{
    public function __construct(
        private readonly AssertCashierOperator $assertOperator,
        private readonly ListCashMovements $listMovements,
        private readonly ListStaffNames $listStaffNames,
    ) {}

    public function handle(CashMovementQueryData $data): CashMovementPageData
    {
        $this->assertOperator->handle();

        $slice = $this->listMovements->handle(new ListCashMovementsData(
            from: $data->from,
            to: $data->to,
            kind: $data->kind,
            cursor: $data->cursor,
        ));
        $movements = $slice->items->toCollection();
        // Only ids of movements already read from the current tenant: ListStaffNames is not tenant scoped.
        $names = $this->listStaffNames->handle($movements->pluck('staff_id')->filter()->values()->all());

        return new CashMovementPageData(
            items: new DataCollection(CashierMovementData::class, $movements
                ->map(static fn (CashMovementData $movement): CashierMovementData => new CashierMovementData(
                    id: $movement->id,
                    kind: $movement->kind,
                    amount_in_cents: $movement->amount_in_cents,
                    description: $movement->description,
                    staff_id: $movement->staff_id,
                    staff_name: $movement->staff_id === null ? null : ($names[$movement->staff_id] ?? null),
                    occurred_on: $movement->occurred_on,
                    created_at: $movement->created_at,
                ))
                ->all()),
            totals: $slice->totals === null ? null : new DataCollection(CashKindTotalData::class, $slice->totals->toCollection()
                ->map(static fn (CashMovementKindTotalData $total): CashKindTotalData => new CashKindTotalData(
                    kind: $total->kind,
                    total_in_cents: $total->total_in_cents,
                ))
                ->all()),
            next_cursor: $slice->next_cursor,
        );
    }
}

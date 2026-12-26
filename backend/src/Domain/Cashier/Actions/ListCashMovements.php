<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashMovementData;
use Domain\Cashier\Data\CashMovementKindTotalData;
use Domain\Cashier\Data\CashMovementSliceData;
use Domain\Cashier\Data\ListCashMovementsData;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Support\CashMovementMapper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;
use Spatie\LaravelData\DataCollection;

/**
 * The movements of a period in slices, newest first, by the index (tenant_id, occurred_on, id). The totals are
 * computed once, with the first slice, and cover every kind of the period even when only one kind is listed.
 */
final class ListCashMovements
{
    public const PER_PAGE = 50;

    public function handle(ListCashMovementsData $data): CashMovementSliceData
    {
        $period = static fn (): Builder => CashMovement::query()->whereBetween('occurred_on', [$data->from, $data->to]);

        $query = $period()->orderByDesc('occurred_on')->orderByDesc('id');
        if ($data->kind !== null) {
            $query->where('kind', $data->kind);
        }
        $page = $query->cursorPaginate(self::PER_PAGE, ['*'], 'cursor', $data->cursor);
        $last = collect($page->items())->last();

        return new CashMovementSliceData(
            items: new DataCollection(CashMovementData::class, array_map(
                static fn (CashMovement $movement): CashMovementData => CashMovementMapper::toData($movement),
                $page->items(),
            )),
            totals: $data->cursor === null ? $this->totals($period()) : null,
            next_cursor: $last !== null && $page->hasMorePages() ? $this->cursorAfter($last) : null,
        );
    }

    /**
     * @param  Builder<CashMovement>  $query
     * @return DataCollection<int, CashMovementKindTotalData> one per kind, 0 when there is no movement of it
     */
    private function totals(Builder $query): DataCollection
    {
        $sums = $query->selectRaw('kind, sum(amount_in_cents) as total')->groupBy('kind')->toBase()->pluck('total', 'kind');

        return new DataCollection(CashMovementKindTotalData::class, array_map(
            static fn (CashMovementKind $kind): CashMovementKindTotalData => new CashMovementKindTotalData(
                kind: $kind,
                total_in_cents: (int) ($sums[$kind->value] ?? 0),
            ),
            CashMovementKind::cases(),
        ));
    }

    /** The date goes as "Y-m-d", as stored: the cursor Laravel builds from the cast attribute adds a time to it. */
    private function cursorAfter(CashMovement $movement): string
    {
        return (new Cursor(['occurred_on' => $movement->occurred_on->toDateString(), 'id' => $movement->id]))->encode();
    }
}

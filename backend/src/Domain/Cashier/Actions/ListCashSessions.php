<?php

declare(strict_types=1);

namespace Domain\Cashier\Actions;

use Domain\Cashier\Data\CashSessionData;
use Domain\Cashier\Data\CashSessionSliceData;
use Domain\Cashier\Data\ListCashSessionsData;
use Domain\Cashier\Models\CashSession;
use Domain\Cashier\Support\CashSessionMapper;
use Illuminate\Pagination\Cursor;
use Spatie\LaravelData\DataCollection;

/**
 * The cash sessions of a period in slices, newest first. Each slice is one index seek on
 * (tenant_id, business_date, id), however far the owner goes.
 */
final class ListCashSessions
{
    public const PER_PAGE = 50;

    public function handle(ListCashSessionsData $data): CashSessionSliceData
    {
        $page = CashSession::query()
            ->whereBetween('business_date', [$data->from, $data->to])
            ->orderByDesc('business_date')
            ->orderByDesc('id')
            ->cursorPaginate(self::PER_PAGE, ['*'], 'cursor', $data->cursor);
        $last = collect($page->items())->last();

        return new CashSessionSliceData(
            items: new DataCollection(CashSessionData::class, array_map(
                static fn (CashSession $session): CashSessionData => CashSessionMapper::toData($session),
                $page->items(),
            )),
            next_cursor: $last !== null && $page->hasMorePages() ? $this->cursorAfter($last) : null,
        );
    }

    /** The date goes as "Y-m-d", as stored: the cursor Laravel builds from the cast attribute adds a time to it. */
    private function cursorAfter(CashSession $session): string
    {
        return (new Cursor(['business_date' => $session->business_date->toDateString(), 'id' => $session->id]))->encode();
    }
}

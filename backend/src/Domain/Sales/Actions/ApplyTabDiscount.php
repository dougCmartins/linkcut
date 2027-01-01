<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\ApplyTabDiscountData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\InvalidDiscountException;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Sales\Support\TabTotals;
use InvalidArgumentException;

/**
 * The discount of the whole tab, in cents or as a percent of the subtotal (the tip is out of it). More than the
 * subtotal is refused here; the split across the lines is written when the tab is sealed (SealTab).
 */
final class ApplyTabDiscount
{
    public function handle(ApplyTabDiscountData $data): TabData
    {
        $tab = Tab::query()->find($data->tab_id) ?? throw new TabNotFoundException;
        if ($tab->status === TabStatus::Closed) {
            throw new TabClosedException;
        }

        // The same subtotal the closing uses, from the same place: what counts as revenue is decided once (TabTotals).
        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $subtotal = TabTotals::compute($items->map(static fn (TabItem $item): array => [
            'kind' => $item->kind->value,
            'charged_in_cents' => $item->charged_in_cents,
        ])->all())['subtotal_in_cents'];

        $discount = $this->amount($data, $subtotal);
        if ($discount > $subtotal) {
            throw new InvalidDiscountException;
        }

        $tab->discount_in_cents = $discount;
        $tab->save();

        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab->fresh(), $items, $payments);
    }

    /** The discount in cents. A percent is rounded half up on the cent, with integer math only. */
    private function amount(ApplyTabDiscountData $data, int $subtotal): int
    {
        if (($data->discount_in_cents === null) === ($data->percent === null)) {
            throw new InvalidArgumentException('A tab discount is given either in cents or as a percent, never both.');
        }

        if ($data->percent !== null) {
            if ($data->percent < 1 || $data->percent > 100) {
                throw new InvalidDiscountException;
            }

            return intdiv($subtotal * $data->percent + 50, 100);
        }

        if ($data->discount_in_cents < 0) {
            throw new InvalidDiscountException;
        }

        return $data->discount_in_cents;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\ChangeTabItemData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\InvalidDiscountException;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Sales\Exceptions\TabItemNotFoundException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use InvalidArgumentException;

/**
 * Courtesy, item discount and item value on one line of an open tab. The value of the line is `charged + discount`,
 * so what was taken away always comes back: a courtesy keeps the amount in `discount_in_cents` and the catalog price
 * (`list_price_in_cents`) is never touched. The tab discount is another story (ApplyTabDiscount).
 */
final class ChangeTabItem
{
    public function handle(ChangeTabItemData $data): TabData
    {
        $tab = Tab::query()->find($data->tab_id) ?? throw new TabNotFoundException;
        if ($tab->status === TabStatus::Closed) {
            throw new TabClosedException;
        }

        $item = TabItem::query()->where('tab_id', $tab->id)->whereKey($data->item_id)->first()
            ?? throw new TabItemNotFoundException;
        $item->fill($this->pricing($item, $data));
        $item->save();

        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab->fresh(), $items, $payments);
    }

    /**
     * What the line becomes. The caller asks for one thing at a time: more than one would be ambiguous.
     *
     * @return array{charged_in_cents: int, discount_in_cents: int, is_courtesy: bool}
     */
    private function pricing(TabItem $item, ChangeTabItemData $data): array
    {
        $asked = array_filter([$data->is_courtesy, $data->discount_in_cents, $data->charged_in_cents], static fn ($value): bool => $value !== null);
        if (count($asked) !== 1) {
            throw new InvalidArgumentException('A change asks for exactly one of courtesy, item discount or item value.');
        }

        $value = $item->charged_in_cents + $item->discount_in_cents;

        if ($data->charged_in_cents !== null) {
            if ($data->charged_in_cents < 0) {
                throw new InvalidDiscountException;
            }

            return ['charged_in_cents' => $data->charged_in_cents, 'discount_in_cents' => 0, 'is_courtesy' => false];
        }

        if ($data->discount_in_cents !== null) {
            if ($data->discount_in_cents < 0 || $data->discount_in_cents > $value) {
                throw new InvalidDiscountException;
            }

            return ['charged_in_cents' => $value - $data->discount_in_cents, 'discount_in_cents' => $data->discount_in_cents, 'is_courtesy' => false];
        }

        if ($data->is_courtesy === true) {
            return ['charged_in_cents' => 0, 'discount_in_cents' => $value, 'is_courtesy' => true];
        }

        // Undoing a courtesy gives the charge back; on a line that is no courtesy, its own discount stays as it is.
        return $item->is_courtesy
            ? ['charged_in_cents' => $value, 'discount_in_cents' => 0, 'is_courtesy' => false]
            : ['charged_in_cents' => $item->charged_in_cents, 'discount_in_cents' => $item->discount_in_cents, 'is_courtesy' => false];
    }
}

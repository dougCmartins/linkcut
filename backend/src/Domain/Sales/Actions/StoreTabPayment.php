<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\StoreTabPaymentData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use InvalidArgumentException;

final class StoreTabPayment
{
    public function handle(StoreTabPaymentData $data): TabData
    {
        $tab = Tab::query()->find($data->tab_id) ?? throw new TabNotFoundException;
        if ($tab->status === TabStatus::Closed) {
            throw new TabClosedException;
        }
        $this->assertValidPayment($data);

        TabPayment::query()->create([
            'tab_id' => $tab->id,
            'method' => $data->method,
            'card_brand' => $data->card_brand,
            'card_kind' => $data->card_kind,
            'amount_in_cents' => $data->amount_in_cents,
            'cash_session_id' => $data->cash_session_id,
        ]);

        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab->fresh(), $items, $payments);
    }

    private function assertValidPayment(StoreTabPaymentData $data): void
    {
        if ($data->amount_in_cents < 1) {
            throw new InvalidArgumentException('Payment amount must be at least 1 cent.');
        }

        if ($data->method === PaymentMethod::Card) {
            if ($data->card_brand === null || $data->card_kind === null) {
                throw new InvalidArgumentException('Card payments require brand and kind.');
            }

            return;
        }

        if ($data->card_brand !== null || $data->card_kind !== null) {
            throw new InvalidArgumentException('Only card payments may set brand and kind.');
        }
    }
}

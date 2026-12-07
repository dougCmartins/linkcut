<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Exceptions\TabPaymentNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;

final class DeleteTabPayment
{
    public function handle(int $tabId, int $paymentId): TabData
    {
        $tab = Tab::query()->find($tabId) ?? throw new TabNotFoundException;
        if ($tab->status === TabStatus::Closed) {
            throw new TabClosedException;
        }

        $payment = TabPayment::query()->where('tab_id', $tabId)->whereKey($paymentId)->first()
            ?? throw new TabPaymentNotFoundException;
        $payment->delete();

        $items = TabItem::query()->where('tab_id', $tab->id)->orderBy('id')->get();
        $payments = TabPayment::query()->where('tab_id', $tab->id)->orderBy('id')->get();

        return TabData::fromModels($tab->fresh(), $items, $payments);
    }
}

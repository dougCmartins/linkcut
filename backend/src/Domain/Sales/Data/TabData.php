<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Sales\Support\TabTotals;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

final class TabData extends Data
{
    /**
     * @param  list<TabItemData>  $items
     * @param  list<TabPaymentData>  $payments
     */
    public function __construct(
        public readonly int $id,
        public readonly TabStatus $status,
        public readonly string $date,
        public readonly ?string $client_name,
        public readonly ?int $staff_id,
        public readonly ?int $booking_request_id,
        public readonly int $discount_in_cents,
        public readonly int $subtotal_in_cents,
        public readonly int $tip_in_cents,
        public readonly int $total_in_cents,
        public readonly int $paid_in_cents,
        public readonly array $items,
        public readonly array $payments,
        public readonly ?string $closed_at = null,
        public readonly ?int $closed_by = null,
    ) {}

    /**
     * @param  Collection<int, TabItem>|list<TabItem>  $items
     * @param  Collection<int, TabPayment>|list<TabPayment>  $payments
     */
    public static function fromModels(Tab $tab, iterable $items, iterable $payments): self
    {
        $itemRows = [];
        $itemData = [];
        foreach ($items as $item) {
            $itemRows[] = [
                'kind' => $item->kind instanceof TabItemKind ? $item->kind->value : (string) $item->kind,
                'charged_in_cents' => (int) $item->charged_in_cents,
            ];
            $itemData[] = new TabItemData(
                id: (int) $item->id,
                tab_id: (int) $item->tab_id,
                kind: $item->kind instanceof TabItemKind ? $item->kind : TabItemKind::from((string) $item->kind),
                ref_id: $item->ref_id !== null ? (int) $item->ref_id : null,
                name: (string) $item->name,
                quantity: (int) $item->quantity,
                list_price_in_cents: (int) $item->list_price_in_cents,
                charged_in_cents: (int) $item->charged_in_cents,
                is_courtesy: (bool) $item->is_courtesy,
                discount_in_cents: (int) $item->discount_in_cents,
                tab_discount_share_in_cents: (int) $item->tab_discount_share_in_cents,
                cost_in_cents: (int) $item->cost_in_cents,
            );
        }

        $paymentData = [];
        $paid = 0;
        foreach ($payments as $payment) {
            $paid += (int) $payment->amount_in_cents;
            $paymentData[] = new TabPaymentData(
                id: (int) $payment->id,
                tab_id: (int) $payment->tab_id,
                method: $payment->method,
                card_brand: $payment->card_brand,
                card_kind: $payment->card_kind,
                amount_in_cents: (int) $payment->amount_in_cents,
                cash_session_id: $payment->cash_session_id !== null ? (int) $payment->cash_session_id : null,
            );
        }

        $live = TabTotals::compute($itemRows, (int) $tab->discount_in_cents);
        $closed = $tab->status === TabStatus::Closed;

        return new self(
            id: (int) $tab->id,
            status: $tab->status instanceof TabStatus ? $tab->status : TabStatus::from((string) $tab->status),
            date: (string) $tab->date,
            client_name: $tab->client_name !== null ? (string) $tab->client_name : null,
            staff_id: $tab->staff_id !== null ? (int) $tab->staff_id : null,
            booking_request_id: $tab->booking_request_id !== null ? (int) $tab->booking_request_id : null,
            discount_in_cents: $closed ? (int) $tab->discount_in_cents : $live['discount_in_cents'],
            subtotal_in_cents: $closed ? (int) $tab->subtotal_in_cents : $live['subtotal_in_cents'],
            tip_in_cents: $closed ? (int) $tab->tip_in_cents : $live['tip_in_cents'],
            total_in_cents: $closed ? (int) $tab->total_in_cents : $live['total_in_cents'],
            paid_in_cents: $paid,
            items: $itemData,
            payments: $paymentData,
            closed_at: $tab->closed_at?->toIso8601String(),
            closed_by: $tab->closed_by !== null ? (int) $tab->closed_by : null,
        );
    }
}

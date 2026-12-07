<?php

declare(strict_types=1);

namespace Domain\Sales\Support;

use Domain\Sales\Enums\TabItemKind;

/**
 * Pure totals for a tab from its item rows (amounts in cents).
 *
 * @param  list<array{kind: string, charged_in_cents: int}>  $items
 * @return array{subtotal_in_cents: int, tip_in_cents: int, discount_in_cents: int, total_in_cents: int}
 */
final class TabTotals
{
    /**
     * @param  list<array{kind: string, charged_in_cents: int}>  $items
     * @return array{subtotal_in_cents: int, tip_in_cents: int, discount_in_cents: int, total_in_cents: int}
     */
    public static function compute(array $items, int $discountInCents = 0): array
    {
        $subtotal = 0;
        $tip = 0;
        foreach ($items as $item) {
            $charged = max(0, (int) $item['charged_in_cents']);
            if ($item['kind'] === TabItemKind::Tip->value) {
                $tip += $charged;
            } else {
                $subtotal += $charged;
            }
        }

        $discount = max(0, min($discountInCents, $subtotal));

        return [
            'subtotal_in_cents' => $subtotal,
            'tip_in_cents' => $tip,
            'discount_in_cents' => $discount,
            'total_in_cents' => $subtotal - $discount + $tip,
        ];
    }
}

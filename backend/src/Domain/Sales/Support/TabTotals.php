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

    /**
     * The tab discount split across the service and product lines, by what each one is charged, with an exact sum.
     * The tip is out of the subtotal, so it takes no share.
     *
     * @param  list<array{kind: string, charged_in_cents: int}>  $items
     * @return list<int> one share per item, in the order given
     */
    public static function discountShares(array $items, int $discountInCents): array
    {
        $discount = self::compute($items, $discountInCents)['discount_in_cents'];

        $weights = [];
        $positions = [];
        $shares = array_fill(0, count($items), 0);
        foreach ($items as $position => $item) {
            if ($item['kind'] === TabItemKind::Tip->value) {
                continue;
            }
            $weights[] = max(0, (int) $item['charged_in_cents']);
            $positions[] = $position;
        }

        if ($discount === 0 || $weights === []) {
            return $shares;
        }

        foreach (AllocateCents::proportional($discount, $weights) as $index => $share) {
            $shares[$positions[$index]] = $share;
        }

        return $shares;
    }
}

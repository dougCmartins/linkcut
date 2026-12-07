<?php

declare(strict_types=1);

namespace Domain\Sales\Support;

/**
 * Splits an integer cent amount across weights with an exact sum.
 * Largest remainder; ties keep the earlier item.
 */
final class AllocateCents
{
    /**
     * @param  list<int>  $weights
     * @return list<int>
     */
    public static function proportional(int $total, array $weights): array
    {
        $count = count($weights);
        if ($count === 0) {
            return [];
        }

        $normalized = array_map(static fn (int $weight): int => max(0, $weight), array_values($weights));
        $weightSum = array_sum($normalized);
        if ($weightSum <= 0) {
            $normalized = array_fill(0, $count, 1);
            $weightSum = $count;
        }

        // Integer math only: floor share and its remainder, so ties compare exactly.
        $parts = [];
        $fractions = [];
        foreach ($normalized as $index => $weight) {
            $parts[$index] = intdiv($total * $weight, $weightSum);
            $fractions[$index] = ($total * $weight) % $weightSum;
        }

        $remainder = $total - array_sum($parts);
        $order = range(0, $count - 1);
        usort($order, static function (int $a, int $b) use ($fractions): int {
            if ($fractions[$a] === $fractions[$b]) {
                return $a <=> $b;
            }

            return $fractions[$b] <=> $fractions[$a];
        });

        for ($i = 0; $i < $remainder; $i++) {
            $parts[$order[$i]]++;
        }

        return array_values($parts);
    }
}

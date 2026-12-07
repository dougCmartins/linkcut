<?php

declare(strict_types=1);

namespace Domain\Sales\Tests\Unit;

use Domain\Sales\Support\AllocateCents;
use PHPUnit\Framework\TestCase;

final class AllocateCentsTest extends TestCase
{
    public function test_split_sums_exactly(): void
    {
        // Arrange
        $total = 100;
        $weights = [30, 30, 40];

        // Act
        $parts = AllocateCents::proportional($total, $weights);

        // Assert
        $this->assertSame(100, array_sum($parts));
        $this->assertSame([30, 30, 40], $parts);
    }

    public function test_zero_weights_split_equally(): void
    {
        // Arrange
        $total = 10;
        $weights = [0, 0, 0];

        // Act
        $parts = AllocateCents::proportional($total, $weights);

        // Assert
        $this->assertSame(10, array_sum($parts));
        $this->assertSame([4, 3, 3], $parts);
    }

    public function test_ties_follow_item_order(): void
    {
        // Arrange — equal fractional remainders; earlier indexes get the leftover cents first
        $total = 100;
        $weights = [1, 1, 1];

        // Act
        $parts = AllocateCents::proportional($total, $weights);

        // Assert
        $this->assertSame(100, array_sum($parts));
        $this->assertSame([34, 33, 33], $parts);
    }
}

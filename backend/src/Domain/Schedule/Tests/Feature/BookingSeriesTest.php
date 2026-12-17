<?php

declare(strict_types=1);

namespace Domain\Schedule\Tests\Feature;

use Domain\Schedule\Models\BookingSeries;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BookingSeriesTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_series_of_another_tenant_is_invisible(): void
    {
        // Arrange
        $ownerA = $this->barbershop();
        $ownerB = $this->barbershop('navalha');
        $seriesOfB = app(CurrentTenant::class)->run($ownerB->tenant_id, fn (): BookingSeries => BookingSeries::query()->create([
            'staff_id' => $this->ownerStaffId($ownerB),
            'periodicity' => 'weekly',
            'occurrences' => 3,
            'starts_on' => '2026-10-20',
        ]));

        // Act
        $seenByA = app(CurrentTenant::class)->run($ownerA->tenant_id, fn (): int => BookingSeries::query()->count());
        $seenByB = app(CurrentTenant::class)->run($ownerB->tenant_id, fn (): int => BookingSeries::query()->whereKey($seriesOfB->id)->count());

        // Assert
        $this->assertSame(0, $seenByA);
        $this->assertSame(1, $seenByB);
    }
}

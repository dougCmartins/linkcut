<?php

declare(strict_types=1);

namespace Domain\Schedule\Tests\Feature;

use Domain\Schedule\Actions\CreateBookingSeries;
use Domain\Schedule\Data\NewBookingSeriesData;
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

    public function test_create_booking_series_saves_the_group_in_the_current_tenant(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);

        // Act
        $seriesId = app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => app(CreateBookingSeries::class)->handle(new NewBookingSeriesData(
            staff_id: $staffId,
            client_id: null,
            created_by_user_id: $owner->id,
            periodicity: 'biweekly',
            occurrences: 4,
            starts_on: '2026-10-21',
        )));

        // Assert
        $series = BookingSeries::withoutGlobalScopes()->findOrFail($seriesId);
        $this->assertSame($owner->tenant_id, $series->tenant_id);
        $this->assertSame($staffId, $series->staff_id);
        $this->assertNull($series->client_id);
        $this->assertSame($owner->id, $series->created_by_user_id);
        $this->assertSame('biweekly', $series->periodicity);
        $this->assertSame(4, $series->occurrences);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Schedule\Tests\Feature;

use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BookingRequestDataTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_new_fields_are_additive(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $request = $this->bookingRequest($owner, '2026-10-20', '10:00', BookingStatus::Confirmed);

        // Act
        $data = app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => BookingRequestData::from($request->fresh())->toArray());

        // Assert
        $this->assertFalse($data['is_fit_in']);
        $this->assertNull($data['series_id']);
        $this->assertSame(
            ['id' => $request->id, 'client_name' => 'Ana Souza', 'client_whatsapp' => '11912345678', 'service_name' => 'Corte',
                'duration_minutes' => 45, 'date' => '2026-10-20', 'starts_at' => '10:00', 'ends_at' => '10:45',
                'status' => 'confirmed', 'staff_id' => $request->staff_id],
            array_intersect_key($data, array_flip(['id', 'client_name', 'client_whatsapp', 'service_name', 'duration_minutes', 'date', 'starts_at', 'ends_at', 'status', 'staff_id'])),
        );
    }
}

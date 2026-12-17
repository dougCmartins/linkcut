<?php

declare(strict_types=1);

namespace Domain\Schedule\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Actions\CreateBookingRequest;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\NewBookingRequestData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Models\BookingSeries;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CreateBookingRequestTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_default_is_pending_and_not_a_fit_in(): void
    {
        // Arrange
        $owner = $this->barbershop();

        // Act
        $created = $this->create($owner, []);

        // Assert
        $row = $this->row($owner, $created->id);
        $this->assertSame(BookingStatus::Pending, $row->status);
        $this->assertFalse($row->is_fit_in);
        $this->assertNull($row->series_id);
        $this->assertNull($row->created_by_user_id);
    }

    public function test_accepts_status_fit_in_series_and_author(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $series = app(CurrentTenant::class)->run($owner->tenant_id, fn (): BookingSeries => BookingSeries::query()->create([
            'staff_id' => $this->ownerStaffId($owner),
            'created_by_user_id' => $owner->id,
            'periodicity' => 'weekly',
            'occurrences' => 4,
            'starts_on' => '2026-10-20',
        ]));

        // Act
        $created = $this->create($owner, [
            'client_id' => null,
            'status' => BookingStatus::Confirmed,
            'is_fit_in' => true,
            'series_id' => $series->id,
            'created_by_user_id' => $owner->id,
        ]);

        // Assert
        $row = $this->row($owner, $created->id);
        $this->assertNull($row->client_id);
        $this->assertSame(BookingStatus::Confirmed, $row->status);
        $this->assertTrue($row->is_fit_in);
        $this->assertSame($series->id, $row->series_id);
        $this->assertSame($owner->id, $row->created_by_user_id);
        $this->assertTrue($created->is_fit_in);
        $this->assertSame($series->id, $created->series_id);
    }

    /** @param array<string, mixed> $overrides */
    private function create(User $owner, array $overrides): BookingRequestData
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn () => app(CreateBookingRequest::class)->handle(new NewBookingRequestData(...[
            'staff_id' => $this->ownerStaffId($owner),
            'client_name' => 'Ana Souza',
            'client_whatsapp' => '11912345678',
            'service_id' => $this->serviceId($owner, 'Corte'),
            'service_ids' => [$this->serviceId($owner, 'Corte')],
            'service_name' => 'Corte',
            'duration_minutes' => 45,
            'date' => '2026-10-20',
            'starts_at' => '10:00',
            'client_email' => '',
            'client_id' => null,
            ...$overrides,
        ])));
    }

    private function row(User $owner, int $id): BookingRequest
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): BookingRequest => BookingRequest::query()->findOrFail($id));
    }
}

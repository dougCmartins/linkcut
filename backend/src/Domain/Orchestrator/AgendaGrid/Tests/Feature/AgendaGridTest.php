<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Tests\Feature;

use Carbon\CarbonImmutable;
use Closure;
use Domain\Identity\Models\User;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingSeries;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffBusinessHour;
use Domain\Team\Models\StaffHourOverride;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET schedule/grid, owner path (docs/planos/agenda-em-grade T3). The owner staff works Mon–Fri 09–19, Sat 09–14,
 * Sun closed. "Now" is Monday 2026-10-19 08:00; 2026-10-21 is a Wednesday and 2026-10-25 a Sunday.
 */
final class AgendaGridTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const WEDNESDAY = '2026-10-21';

    private const SUNDAY = '2026-10-25';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
    }

    public function test_owner_gets_one_column_per_active_staff(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        $activeId = $this->staff($owner, 'Bruno');
        $this->staff($owner, 'Inativo', active: false);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk()
            ->assertJsonPath('date', self::WEDNESDAY)
            ->assertJsonCount(2, 'columns')
            ->assertJsonStructure(['date', 'columns' => [[
                'staff_id', 'staff_name', 'is_open', 'opens_at', 'closes_at', 'break_starts_at', 'break_ends_at',
                'can_block', 'appointments', 'blocks',
            ]]]);
        $this->assertSame([$ownerStaffId, $activeId], array_column($response->json('columns'), 'staff_id'));
        $this->assertSame('Bruno', $response->json('columns.1.staff_name'));
    }

    public function test_missing_date_defaults_to_the_unit_today(): void
    {
        // Arrange: 2026-10-19 20:00 UTC is already Tuesday 09:00 in Auckland (the app runs in UTC)
        $owner = $this->barbershop();
        Tenant::query()->whereKey($owner->tenant_id)->update(['timezone' => 'Pacific/Auckland']);
        $this->travelTo(CarbonImmutable::parse('2026-10-19 20:00', 'UTC'));
        $this->bookingRequest($owner, '2026-10-20', '10:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/schedule/grid');

        // Assert
        $response->assertOk()->assertJsonPath('date', '2026-10-20');
        $this->assertSame(['10:00'], array_column($response->json('columns.0.appointments'), 'starts_at'));
    }

    public function test_grid_lists_every_status_but_rejected(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Pending);
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed);
        $this->bookingRequest($owner, self::WEDNESDAY, '11:00', BookingStatus::Completed);
        $this->bookingRequest($owner, self::WEDNESDAY, '12:00', BookingStatus::Cancelled);
        $this->bookingRequest($owner, self::WEDNESDAY, '13:00', BookingStatus::Rejected);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $this->assertSame(
            ['pending', 'confirmed', 'completed', 'cancelled'],
            array_column($response->json('columns.0.appointments'), 'status'),
        );
    }

    /** @return array<string, array{0: string}> */
    public static function invalidDates(): array
    {
        return [
            'month 13, day 40' => ['2026-13-40'],
            'February 30' => ['2026-02-30'],
            'text' => ['amanha'],
            'other format' => ['21/10/2026'],
        ];
    }

    #[DataProvider('invalidDates')]
    public function test_invalid_date_is_rejected(string $date): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, '2026-03-02', '10:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $tablesRead = [];
        DB::listen(function (QueryExecuted $query) use (&$tablesRead): void {
            foreach (['booking_requests', 'staff_business_hours', 'staff_time_blocks', 'staff_hour_overrides'] as $table) {
                if (str_contains($query->sql, $table)) {
                    $tablesRead[] = $table;
                }
            }
        });

        // Act
        $response = $this->grid($date);

        // Assert
        $response->assertStatus(422)->assertJsonValidationErrors(['date']);
        $this->assertSame([], $tablesRead);
    }

    public function test_grid_never_returns_another_tenant_data(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $other = $this->barbershop('outra');
        $otherStaffId = $this->ownerStaffId($other);
        $otherBarberId = $this->staff($other, 'Barbeiro da outra');
        $this->bookingRequest($other, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['client_name' => 'Cliente da outra']);
        $this->block($other, $otherStaffId, self::WEDNESDAY.' 15:00', self::WEDNESDAY.' 16:00');
        $this->block($other, $otherStaffId, '2026-10-14 17:00', '2026-10-14 18:00', weekdays: [3]);
        $this->override($other, $otherStaffId, self::WEDNESDAY, self::WEDNESDAY, ['opens_at' => '06:00', 'closes_at' => '07:00']);
        $ownerStaffId = $this->ownerStaffId($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $this->assertSame([$ownerStaffId], array_column($response->json('columns'), 'staff_id'));
        $this->assertSame([], $response->json('columns.0.appointments'));
        $this->assertSame([], $response->json('columns.0.blocks'));
        $this->assertSame(['09:00', '19:00'], [$response->json('columns.0.opens_at'), $response->json('columns.0.closes_at')]);
        $this->assertStringNotContainsString('Cliente da outra', $response->getContent());
        $this->assertNotContains($otherBarberId, array_column($response->json('columns'), 'staff_id'));
    }

    public function test_closed_weekday_is_flagged(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $sunday = $this->grid(self::SUNDAY);
        $wednesday = $this->grid(self::WEDNESDAY);

        // Assert
        $sunday->assertOk()->assertJsonPath('columns.0.is_open', false);
        $wednesday->assertOk()->assertJsonPath('columns.0.is_open', true);
    }

    public function test_weekly_block_is_expanded_for_the_requested_day(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $weekly = $this->block($owner, $staffId, '2026-10-14 15:00', '2026-10-14 16:00', weekdays: [3], note: 'Academia');
        $this->block($owner, $staffId, '2026-10-22 10:00', '2026-10-22 11:00');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $this->assertSame(
            [['id' => $weekly->id, 'starts_at' => '15:00', 'ends_at' => '16:00', 'note' => 'Academia', 'recurring' => true, 'multi_day' => false]],
            $response->json('columns.0.blocks'),
        );
    }

    public function test_break_is_returned(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->inTenant($owner, fn () => StaffBusinessHour::query()->where('staff_id', $staffId)->where('weekday', 3)
            ->update(['break_starts_at' => '12:00', 'break_ends_at' => '13:00']));
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk()
            ->assertJsonPath('columns.0.break_starts_at', '12:00')
            ->assertJsonPath('columns.0.break_ends_at', '13:00');
    }

    public function test_grid_appointments_have_no_money_fields(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['price_in_cents' => 5000]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $this->assertSame(
            ['id', 'staff_id', 'client_name', 'client_whatsapp', 'service_name', 'starts_at', 'ends_at', 'status', 'can_cancel', 'is_fit_in', 'series_id'],
            array_keys($response->json('columns.0.appointments.0')),
        );
        $this->assertSame([], array_values(array_filter(
            $this->keysOf($response->json()),
            fn (string $key): bool => (bool) preg_match('/price|cost|total|amount|revenue|commission|_in_cents$/i', $key),
        )));
    }

    public function test_grid_requires_authentication(): void
    {
        // Arrange
        $this->barbershop();

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertUnauthorized();
    }

    public function test_owner_can_block_every_column_and_cancel_pending_or_confirmed(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $barberId = $this->staff($owner, 'Bruno');
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Pending);
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberId]);
        $this->bookingRequest($owner, self::WEDNESDAY, '11:00', BookingStatus::Completed);
        $this->bookingRequest($owner, self::WEDNESDAY, '12:00', BookingStatus::Cancelled, attributes: ['staff_id' => $barberId]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $columns = $response->json('columns');
        $this->assertSame([true, true], array_column($columns, 'can_block'));
        $cancel = [];
        foreach ($columns as $column) {
            foreach ($column['appointments'] as $appointment) {
                $cancel[$appointment['status']] = $appointment['can_cancel'];
            }
        }
        ksort($cancel);
        $this->assertSame(['cancelled' => false, 'completed' => false, 'confirmed' => true, 'pending' => true], $cancel);
    }

    public function test_owner_sees_every_contact(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $barberId = $this->staff($owner, 'Bruno');
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Confirmed, attributes: ['client_whatsapp' => '11911111111']);
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Pending, attributes: ['staff_id' => $barberId, 'client_whatsapp' => '11922222222']);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk()
            ->assertJsonPath('columns.0.appointments.0.client_whatsapp', '11911111111')
            ->assertJsonPath('columns.1.appointments.0.client_whatsapp', '11922222222');
    }

    public function test_hour_override_opens_or_closes_the_column(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->override($owner, $staffId, self::SUNDAY, self::SUNDAY, [
            'opens_at' => '10:00', 'closes_at' => '14:00', 'break_starts_at' => '12:00', 'break_ends_at' => '12:30',
        ]);
        $this->override($owner, $staffId, self::WEDNESDAY, self::WEDNESDAY, ['is_open' => false]);
        $this->actingAsOwner($owner);

        // Act
        $sunday = $this->grid(self::SUNDAY);
        $wednesday = $this->grid(self::WEDNESDAY);

        // Assert
        $sunday->assertOk();
        $this->assertSame(
            [true, '10:00', '14:00', '12:00', '12:30'],
            $this->hoursOf($sunday->json('columns.0')),
        );
        $wednesday->assertOk();
        $this->assertSame([false, null, null, null, null], $this->hoursOf($wednesday->json('columns.0')));
    }

    public function test_closed_column_has_no_hours(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->inTenant($owner, fn () => StaffBusinessHour::query()->where('staff_id', $staffId)->where('weekday', 0)
            ->update(['break_starts_at' => '12:00', 'break_ends_at' => '13:00']));
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::SUNDAY);

        // Assert
        $response->assertOk();
        $this->assertSame([false, null, null, null, null], $this->hoursOf($response->json('columns.0')));
    }

    public function test_staff_not_working_but_booked_gets_a_column(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $bookedId = $this->staff($owner, 'Desativado com cliente', active: false);
        $this->staff($owner, 'Desativado sem cliente', active: false);
        $this->block($owner, $bookedId, self::WEDNESDAY.' 15:00', self::WEDNESDAY.' 16:00');
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Pending, attributes: ['staff_id' => $bookedId]);
        $this->bookingRequest($owner, self::WEDNESDAY, '11:00', BookingStatus::Confirmed, attributes: ['staff_id' => $bookedId]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $this->assertSame([$this->ownerStaffId($owner), $bookedId], array_column($response->json('columns'), 'staff_id'));
        $column = $response->json('columns.1');
        $this->assertSame([false, null, null, null, null], $this->hoursOf($column));
        $this->assertFalse($column['can_block']);
        $this->assertSame([], $column['blocks']);
        $this->assertSame(['10:00', '11:00'], array_column($column['appointments'], 'starts_at'));
    }

    public function test_grid_exposes_fit_in_series_and_multi_day(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $series = $this->inTenant($owner, fn (): BookingSeries => BookingSeries::query()->create([
            'staff_id' => $staffId,
            'created_by_user_id' => $owner->id,
            'periodicity' => 'weekly',
            'occurrences' => 4,
            'starts_on' => self::WEDNESDAY,
        ]));
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Confirmed, attributes: ['series_id' => $series->id]);
        $this->bookingRequest($owner, self::WEDNESDAY, '09:30', BookingStatus::Confirmed, attributes: ['is_fit_in' => true]);
        $this->block($owner, $staffId, '2026-10-20 18:00', '2026-10-22 10:00');
        $this->block($owner, $staffId, self::WEDNESDAY.' 15:00', self::WEDNESDAY.' 16:00');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $appointments = $response->json('columns.0.appointments');
        $this->assertSame([[$series->id, false], [null, true]], array_map(
            fn (array $appointment): array => [$appointment['series_id'], $appointment['is_fit_in']],
            $appointments,
        ));
        $this->assertSame(
            [['00:00', '23:59', true], ['15:00', '16:00', false]],
            array_map(fn (array $block): array => [$block['starts_at'], $block['ends_at'], $block['multi_day']], $response->json('columns.0.blocks')),
        );
    }

    public function test_barber_gets_no_columns_yet(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk()
            ->assertJsonPath('date', self::WEDNESDAY)
            ->assertJsonPath('columns', []);
    }

    private function grid(string $date): TestResponse
    {
        return $this->getJson('/api/schedule/grid?date='.urlencode($date));
    }

    /**
     * @param  array<string, mixed>  $column
     * @return array{0: bool, 1: ?string, 2: ?string, 3: ?string, 4: ?string}
     */
    private function hoursOf(array $column): array
    {
        return [$column['is_open'], $column['opens_at'], $column['closes_at'], $column['break_starts_at'], $column['break_ends_at']];
    }

    /**
     * Every key of a JSON body, at any depth.
     *
     * @param  array<int|string, mixed>  $body
     * @return list<string>
     */
    private function keysOf(array $body): array
    {
        $keys = [];
        foreach ($body as $key => $value) {
            if (is_string($key)) {
                $keys[] = $key;
            }
            if (is_array($value)) {
                $keys = [...$keys, ...$this->keysOf($value)];
            }
        }

        return $keys;
    }

    /** An active staff member with the unit hours (Mon–Fri 09–19, Sat 09–14). */
    private function staff(User $owner, string $name, bool $active = true): int
    {
        return $this->inTenant($owner, function () use ($owner, $name, $active): int {
            $staff = Staff::query()->create(['user_id' => null, 'name' => $name, 'active' => $active]);
            SeedStaffSchedule::forStaff($owner->tenant_id, $staff->id);

            return (int) $staff->id;
        });
    }

    /** @param list<int>|null $weekdays a weekly block when given */
    private function block(User $owner, int $staffId, string $startsAt, string $endsAt, ?array $weekdays = null, ?string $note = null): StaffTimeBlock
    {
        return $this->inTenant($owner, fn (): StaffTimeBlock => StaffTimeBlock::query()->create([
            'staff_id' => $staffId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'recurrence' => $weekdays !== null ? StaffTimeBlockRecurrence::Weekly : null,
            'weekdays' => $weekdays,
            'note' => $note,
        ]));
    }

    /** @param array<string, mixed> $attributes */
    private function override(User $owner, int $staffId, string $startsOn, string $endsOn, array $attributes): void
    {
        $this->inTenant($owner, fn () => StaffHourOverride::query()->create([
            'staff_id' => $staffId,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'is_open' => true,
            ...$attributes,
        ]));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function inTenant(User $owner, Closure $callback): mixed
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, $callback);
    }
}

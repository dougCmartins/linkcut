<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Tests\Feature;

use Carbon\CarbonImmutable;
use Closure;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffSchedule\Tests\Concerns\StaffBlocksFixtures;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingSeries;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Team\Enums\StaffTimeBlockRecurrence;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffBusinessHour;
use Domain\Team\Models\StaffHourOverride;
use Domain\Team\Models\StaffPermission;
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
 * GET schedule/grid for the owner and the barber (docs/planos/agenda-em-grade T3, T3b). The owner staff works Mon–Fri 09–19, Sat 09–14,
 * Sun closed. "Now" is Monday 2026-10-19 08:00; 2026-10-21 is a Wednesday and 2026-10-25 a Sunday.
 */
final class AgendaGridTest extends TestCase
{
    use RefreshDatabase;
    use StaffBlocksFixtures;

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
            ['id', 'staff_id', 'client_name', 'client_whatsapp', 'service_name', 'starts_at', 'ends_at', 'status', 'can_cancel', 'can_answer', 'is_fit_in', 'series_id'],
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
        $cancelledOnlyId = $this->staff($owner, 'Desativado com cancelado', active: false);
        $this->staff($owner, 'Desativado sem cliente', active: false);
        $this->block($owner, $bookedId, self::WEDNESDAY.' 15:00', self::WEDNESDAY.' 16:00');
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Pending, attributes: ['staff_id' => $bookedId]);
        $this->bookingRequest($owner, self::WEDNESDAY, '11:00', BookingStatus::Confirmed, attributes: ['staff_id' => $bookedId]);
        $this->bookingRequest($owner, self::WEDNESDAY, '12:00', BookingStatus::Cancelled, attributes: ['staff_id' => $cancelledOnlyId]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $this->assertSame([$this->ownerStaffId($owner), $bookedId, $cancelledOnlyId], array_column($response->json('columns'), 'staff_id'));
        $column = $response->json('columns.1');
        $this->assertSame([false, null, null, null, null], $this->hoursOf($column));
        $this->assertFalse($column['can_block']);
        $this->assertSame([], $column['blocks']);
        $this->assertSame(['10:00', '11:00'], array_column($column['appointments'], 'starts_at'));
        $cancelledOnly = $response->json('columns.2');
        $this->assertSame([false, null, null, null, null], $this->hoursOf($cancelledOnly));
        $this->assertFalse($cancelledOnly['can_block']);
        $this->assertSame(['cancelled'], array_column($cancelledOnly['appointments'], 'status'));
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

    public function test_barber_without_unit_agenda_permission_gets_only_own_column(): void
    {
        // Arrange: colleagues who work, and one who only comes as an extra column (deactivated, but booked)
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner);
        $deactivatedId = $this->staff($owner, 'Desativado com cliente', active: false);
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Confirmed, attributes: ['client_name' => 'Cliente da dona']);
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $deactivatedId, 'client_name' => 'Cliente do desativado']);
        $this->block($owner, $this->ownerStaffId($owner), self::WEDNESDAY.' 15:00', self::WEDNESDAY.' 16:00', note: 'Dentista da dona');
        $this->actingAsOwner($barber);

        // Act
        $withoutBooking = $this->grid(self::WEDNESDAY);
        $this->bookingRequest($owner, self::WEDNESDAY, '11:00', BookingStatus::Pending, attributes: ['staff_id' => $barberStaffId]);
        $withBooking = $this->grid(self::WEDNESDAY);

        // Assert
        $withoutBooking->assertOk()->assertJsonPath('date', self::WEDNESDAY)->assertJsonPath('columns.0.appointments', []);
        $withBooking->assertOk();
        $this->assertSame(['11:00'], array_column($withBooking->json('columns.0.appointments'), 'starts_at'));
        foreach ([$withoutBooking, $withBooking] as $response) {
            $this->assertSame([$barberStaffId], array_column($response->json('columns'), 'staff_id'));
            $this->assertStringNotContainsString('Cliente da dona', $response->getContent());
            $this->assertStringNotContainsString('Cliente do desativado', $response->getContent());
            $this->assertStringNotContainsString('Dentista da dona', $response->getContent());
        }
    }

    public function test_barber_with_unit_agenda_permission_sees_all_columns_but_not_colleagues_contacts(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        $colleagueId = $this->staff($owner, 'Bruno');
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Confirmed, attributes: ['client_whatsapp' => '11911111111']);
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId, 'client_whatsapp' => '11922222222']);
        $this->bookingRequest($owner, self::WEDNESDAY, '11:00', BookingStatus::Confirmed, attributes: ['staff_id' => $colleagueId, 'client_whatsapp' => '11933333333', 'client_name' => 'Cliente do Bruno']);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk()->assertJsonPath('columns.2.appointments.0.client_name', 'Cliente do Bruno');
        $this->assertSame(
            [$this->ownerStaffId($owner) => [null], $barberStaffId => ['11922222222'], $colleagueId => [null]],
            $this->appointmentFieldByColumn($response, 'client_whatsapp'),
        );
        $this->assertStringNotContainsString('11911111111', $response->getContent());
        $this->assertStringNotContainsString('11933333333', $response->getContent());
    }

    public function test_can_block_follows_owner_and_manage_own_blocks(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);

        // Act
        $this->actingAsOwner($owner);
        $asOwner = $this->grid(self::WEDNESDAY);
        $this->actingAsOwner($barber);
        $withoutKey = $this->grid(self::WEDNESDAY);
        $this->grantOwnBlocks($owner, $barberStaffId);
        $withKey = $this->grid(self::WEDNESDAY);

        // Assert
        $canBlock = fn (TestResponse $response): array => array_column($response->assertOk()->json('columns'), 'can_block', 'staff_id');
        $this->assertSame([$ownerStaffId => true, $barberStaffId => true], $canBlock($asOwner));
        $this->assertSame([$ownerStaffId => false, $barberStaffId => false], $canBlock($withoutKey));
        $this->assertSame([$ownerStaffId => false, $barberStaffId => true], $canBlock($withKey));
    }

    public function test_can_cancel_follows_role_and_status(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        foreach ([$ownerStaffId, $barberStaffId] as $staffId) {
            $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Pending, attributes: ['staff_id' => $staffId]);
            $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
            $this->bookingRequest($owner, self::WEDNESDAY, '11:00', BookingStatus::Completed, attributes: ['staff_id' => $staffId]);
            $this->bookingRequest($owner, self::WEDNESDAY, '12:00', BookingStatus::Cancelled, attributes: ['staff_id' => $staffId]);
        }

        // Act
        $this->actingAsOwner($owner);
        $asOwner = $this->grid(self::WEDNESDAY);
        $this->actingAsOwner($barber);
        $asBarber = $this->grid(self::WEDNESDAY);

        // Assert: in each column, pending, confirmed, completed, cancelled
        $byStatus = [true, true, false, false];
        $this->assertSame(
            [$ownerStaffId => $byStatus, $barberStaffId => $byStatus],
            $this->appointmentFieldByColumn($asOwner, 'can_cancel'),
        );
        $this->assertSame(
            [$ownerStaffId => [false, false, false, false], $barberStaffId => $byStatus],
            $this->appointmentFieldByColumn($asBarber, 'can_cancel'),
        );
    }

    public function test_can_answer_follows_role_and_status_and_matches_the_accept_route(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        foreach ([$ownerStaffId, $barberStaffId] as $staffId) {
            $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Pending, attributes: ['staff_id' => $staffId]);
            $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
            $this->bookingRequest($owner, self::WEDNESDAY, '11:00', BookingStatus::Completed, attributes: ['staff_id' => $staffId]);
            $this->bookingRequest($owner, self::WEDNESDAY, '12:00', BookingStatus::Cancelled, attributes: ['staff_id' => $staffId]);
        }

        // Act: both read the grid before the barber answers, while every request is still pending
        $this->actingAsOwner($owner);
        $asOwner = $this->grid(self::WEDNESDAY);
        $this->actingAsOwner($barber);
        $asBarber = $this->grid(self::WEDNESDAY);
        $accepted = [];
        foreach ($asBarber->json('columns') as $column) {
            $accepted[$column['staff_id']] = $this->patchJson("/api/schedule/requests/{$column['appointments'][0]['id']}/accept")->status();
        }

        // Assert: in each column, pending, confirmed, completed, cancelled
        $pendingOnly = [true, false, false, false];
        $this->assertSame(
            [$ownerStaffId => $pendingOnly, $barberStaffId => $pendingOnly],
            $this->appointmentFieldByColumn($asOwner, 'can_answer'),
        );
        $this->assertSame(
            [$ownerStaffId => [false, false, false, false], $barberStaffId => $pendingOnly],
            $this->appointmentFieldByColumn($asBarber, 'can_answer'),
        );
        $this->assertSame([$ownerStaffId => 403, $barberStaffId => 200], $accepted);
    }

    public function test_whatsapp_only_where_the_user_may_see_it(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        [$barberWithKey, $withKeyId] = $this->barberStaff($owner, seeUnitAgenda: true);
        [$barberWithoutKey, $withoutKeyId] = $this->barberStaff($owner);
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Confirmed, attributes: ['client_whatsapp' => '11911111111']);
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $withKeyId, 'client_whatsapp' => '11922222222']);
        $this->bookingRequest($owner, self::WEDNESDAY, '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $withoutKeyId, 'client_whatsapp' => '11933333333']);

        // Act
        $this->actingAsOwner($owner);
        $asOwner = $this->grid(self::WEDNESDAY);
        $this->actingAsOwner($barberWithKey);
        $withKey = $this->grid(self::WEDNESDAY);
        $this->actingAsOwner($barberWithoutKey);
        $withoutKey = $this->grid(self::WEDNESDAY);

        // Assert
        $this->assertSame(
            [$ownerStaffId => ['11911111111'], $withKeyId => ['11922222222'], $withoutKeyId => ['11933333333']],
            $this->appointmentFieldByColumn($asOwner, 'client_whatsapp'),
        );
        $this->assertSame(
            [$ownerStaffId => [null], $withKeyId => ['11922222222'], $withoutKeyId => [null]],
            $this->appointmentFieldByColumn($withKey, 'client_whatsapp'),
        );
        $this->assertSame([$withoutKeyId => ['11933333333']], $this->appointmentFieldByColumn($withoutKey, 'client_whatsapp'));
    }

    public function test_block_note_only_where_the_user_may_see_it(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        $this->block($owner, $ownerStaffId, self::WEDNESDAY.' 15:00', self::WEDNESDAY.' 16:00', note: 'Dentista');
        $this->block($owner, $barberStaffId, self::WEDNESDAY.' 17:00', self::WEDNESDAY.' 18:00', note: 'Academia');

        // Act
        $this->actingAsOwner($owner);
        $asOwner = $this->grid(self::WEDNESDAY);
        $this->actingAsOwner($barber);
        $asBarber = $this->grid(self::WEDNESDAY);

        // Assert: the colleague's block still comes, without its note
        $blocks = fn (TestResponse $response): array => array_map(
            fn (array $columnBlocks): array => array_column($columnBlocks, 'note', 'starts_at'),
            array_column($response->assertOk()->json('columns'), 'blocks', 'staff_id'),
        );
        $this->assertSame([$ownerStaffId => ['15:00' => 'Dentista'], $barberStaffId => ['17:00' => 'Academia']], $blocks($asOwner));
        $this->assertSame([$ownerStaffId => ['15:00' => null], $barberStaffId => ['17:00' => 'Academia']], $blocks($asBarber));
        $this->assertStringNotContainsString('Dentista', $asBarber->getContent());
    }

    public function test_barber_never_gets_another_tenant_data(): void
    {
        // Arrange: the barber sees their whole unit; another barbershop and another unit of the same organization stay out
        $owner = $this->barbershop('rafael');
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        $branch = Tenant::factory()->create(['organization_id' => $owner->organization_id, 'slug' => 'filial']);
        app(CurrentTenant::class)->run($branch->id, fn () => app(CreateDefaultSettings::class)->handle(new DefaultSettingsData));
        $branchUser = User::factory()->create(['tenant_id' => $branch->id, 'organization_id' => $owner->organization_id]);
        foreach ([$branchUser, $this->barbershop('outra')] as $foreign) {
            $foreignStaffId = $this->staff($foreign, 'Barbeiro de fora');
            $this->bookingRequest($foreign, self::WEDNESDAY, '10:00', BookingStatus::Confirmed, attributes: ['staff_id' => $foreignStaffId, 'client_name' => 'Cliente de fora']);
            $this->block($foreign, $foreignStaffId, self::WEDNESDAY.' 15:00', self::WEDNESDAY.' 16:00', note: 'Bloqueio de fora');
        }
        $this->actingAsOwner($barber);

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk();
        $this->assertSame([$this->ownerStaffId($owner), $barberStaffId], array_column($response->json('columns'), 'staff_id'));
        $this->assertSame([[], []], array_column($response->json('columns'), 'appointments'));
        $this->assertSame([[], []], array_column($response->json('columns'), 'blocks'));
        $this->assertStringNotContainsString('de fora', $response->getContent());
    }

    /** @return array<string, array{0: bool}> */
    public static function staffElsewhere(): array
    {
        return [
            'no staff record at all' => [false],
            'a staff record only in another unit' => [true],
        ];
    }

    #[DataProvider('staffElsewhere')]
    public function test_barber_without_staff_in_the_unit_gets_nothing(bool $hasStaffInAnotherUnit): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, self::WEDNESDAY, '10:00', BookingStatus::Confirmed);
        $barber = User::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'organization_id' => $owner->organization_id,
            'role' => UserRole::Barber,
        ]);
        if ($hasStaffInAnotherUnit) {
            $this->inTenant($this->barbershop('outra'), function () use ($barber): void {
                $staff = Staff::query()->create(['user_id' => $barber->id, 'name' => 'Barbeiro', 'active' => true]);
                StaffPermission::query()->create(['staff_id' => $staff->id, 'see_unit_agenda' => true, 'manage_own_blocks' => true]);
            });
        }
        $this->actingAsOwner($barber);
        $bookingReads = [];
        DB::listen(function (QueryExecuted $query) use (&$bookingReads): void {
            if (str_contains($query->sql, 'booking_requests')) {
                $bookingReads[] = $query->sql;
            }
        });

        // Act
        $response = $this->grid(self::WEDNESDAY);

        // Assert
        $response->assertOk()->assertExactJson(['date' => self::WEDNESDAY, 'columns' => []]);
        $this->assertSame([], $bookingReads);
    }

    /** AC-T3g: can_block against POST team/staff/{id}/blocks (T3b) and can_cancel against POST schedule/requests/{id}/cancel (T4). */
    public function test_flags_match_what_the_write_routes_accept(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        [$allowed, $allowedId] = $this->barberStaff($owner, seeUnitAgenda: true);
        [$denied, $deniedId] = $this->barberStaff($owner, seeUnitAgenda: true);
        [$ownColumnOnly, $ownColumnOnlyId] = $this->barberStaff($owner);
        $this->grantOwnBlocks($owner, $allowedId);
        $this->grantOwnBlocks($owner, $ownColumnOnlyId);
        foreach ([$ownerStaffId, $allowedId, $deniedId, $ownColumnOnlyId] as $staffId) {
            $this->bookingRequest($owner, self::WEDNESDAY, '14:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
        }

        // Act
        $flags = [];
        $statuses = [];
        foreach (['owner' => $owner, 'allowed' => $allowed, 'denied' => $denied, 'own column only' => $ownColumnOnly] as $who => $user) {
            $this->actingAsOwner($user);
            foreach ($this->grid(self::WEDNESDAY)->assertOk()->json('columns') as $column) {
                $flags[$who][$column['staff_id']] = $column['can_block'];
                $statuses[$who][$column['staff_id']] = $this->postJson("/api/team/staff/{$column['staff_id']}/blocks", $this->payload())->status();
            }
        }
        // Cancelling changes the grid: the barbers go first, so the owner still finds what is left to cancel.
        $cancelFlags = [];
        $cancelled = [];
        foreach (['allowed' => $allowed, 'denied' => $denied, 'own column only' => $ownColumnOnly, 'owner' => $owner] as $who => $user) {
            $this->actingAsOwner($user);
            foreach ($this->grid(self::WEDNESDAY)->assertOk()->json('columns') as $column) {
                foreach ($column['appointments'] as $appointment) {
                    $cancelFlags[$who][$column['staff_id']][] = $appointment['can_cancel'];
                    $cancelled[$who][$column['staff_id']][] = $this->postJson("/api/schedule/requests/{$appointment['id']}/cancel")->status() === 200;
                }
            }
        }

        // Assert
        $this->assertSame([
            'owner' => [$ownerStaffId => true, $allowedId => true, $deniedId => true, $ownColumnOnlyId => true],
            'allowed' => [$ownerStaffId => false, $allowedId => true, $deniedId => false, $ownColumnOnlyId => false],
            'denied' => [$ownerStaffId => false, $allowedId => false, $deniedId => false, $ownColumnOnlyId => false],
            'own column only' => [$ownColumnOnlyId => true],
        ], $flags);
        $this->assertSame(
            array_map(fn (array $columns): array => array_map(fn (bool $canBlock): int => $canBlock ? 201 : 403, $columns), $flags),
            $statuses,
        );
        $this->assertSame([
            'allowed' => [$ownerStaffId => [false], $allowedId => [true], $deniedId => [false], $ownColumnOnlyId => [false]],
            'denied' => [$ownerStaffId => [false], $allowedId => [false], $deniedId => [true], $ownColumnOnlyId => [false]],
            'own column only' => [$ownColumnOnlyId => [true]],
            'owner' => [$ownerStaffId => [true], $allowedId => [false], $deniedId => [false], $ownColumnOnlyId => [false]],
        ], $cancelFlags);
        $this->assertSame($cancelFlags, $cancelled);
    }

    private function grid(string $date): TestResponse
    {
        return $this->getJson('/api/schedule/grid?date='.urlencode($date));
    }

    /** @return array<int, list<mixed>> one field of every appointment, by staff id */
    private function appointmentFieldByColumn(TestResponse $response, string $field): array
    {
        return array_map(
            fn (array $appointments): array => array_column($appointments, $field),
            array_column($response->assertOk()->json('columns'), 'appointments', 'staff_id'),
        );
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

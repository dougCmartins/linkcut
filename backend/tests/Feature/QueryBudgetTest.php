<?php

declare(strict_types=1);

namespace Tests\Feature;

use Closure;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Client\Models\Client;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Notification\Jobs\SendPushToClient;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Orchestrator\Tab\Actions\CloseTab;
use Domain\Orchestrator\Tab\Actions\OpenTabForBooking;
use Domain\Orchestrator\Tab\Actions\RecordTabPayment;
use Domain\Orchestrator\Tab\Data\ClosedTabData;
use Domain\Orchestrator\Tab\Data\RecordTabPaymentData;
use Domain\Sales\Actions\ApplyTabDiscount;
use Domain\Sales\Data\ApplyTabDiscountData;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Actions\CreateDefaultSettings;
use Domain\Settings\Data\DefaultSettingsData;
use Domain\Settings\Models\Image;
use Domain\Settings\Models\ProfileSettings;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffHourOverride;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Enums\OrganizationType;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Guards against N+1: the number of queries of the busiest paths must not grow with the data
 * (more barbershops, more appointments, more clients).
 */
final class QueryBudgetTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
    }

    public function test_client_appointments_take_the_same_queries_for_one_or_five_barbershops(): void
    {
        // Arrange
        $one = $this->clientWithBookingsAt(1, 'ana@example.com');
        $five = $this->clientWithBookingsAt(5, 'bia@example.com');

        // Act
        $forOne = $this->countQueries(fn () => $this->asClient($one)->getJson('/api/client/appointments')->assertOk()->assertJsonCount(1));
        $forFive = $this->countQueries(fn () => $this->asClient($five)->getJson('/api/client/appointments')->assertOk()->assertJsonCount(5));

        // Assert
        $this->assertSame($forOne, $forFive, "1 barbershop: {$forOne} queries; 5 barbershops: {$forFive}");
    }

    public function test_reminders_take_the_same_queries_for_one_or_twenty_appointments(): void
    {
        // Arrange: the client pushes run later in the queue worker, not in this command.
        Queue::fake([SendPushToClient::class]);
        $owner = $this->barbershop();
        $this->remindableBookings($owner, 1);
        $forOne = $this->countQueries(fn () => $this->artisan('schedule:send-reminders')->expectsOutput('Reminders sent: 1'));
        $this->remindableBookings($owner, 20);

        // Act
        $forTwenty = $this->countQueries(fn () => $this->artisan('schedule:send-reminders')->expectsOutput('Reminders sent: 20'));

        // Assert
        $this->assertSame($forOne, $forTwenty, "1 reminder: {$forOne} queries; 20 reminders: {$forTwenty}");
    }

    public function test_invitations_take_the_same_queries_for_one_or_twenty_clients(): void
    {
        // Arrange
        Client::factory()->create(['created_at' => now()->subDay()]);
        $forOne = $this->countQueries(fn () => $this->artisan('client:invite-registration')->expectsOutput('Invitations sent: 1'));
        Client::factory()->count(20)->create(['created_at' => now()->subDay()]);

        // Act
        $forTwenty = $this->countQueries(fn () => $this->artisan('client:invite-registration')->expectsOutput('Invitations sent: 20'));

        // Assert
        $this->assertSame($forOne, $forTwenty, "1 invitation: {$forOne} queries; 20 invitations: {$forTwenty}");
    }

    public function test_a_public_booking_stays_within_its_query_budget(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $payload = [
            'client_name' => 'João Silva',
            'client_whatsapp' => '(11) 91234-5678',
            'client_email' => 'joao@example.com',
            'service_ids' => [$this->serviceId($owner, 'Corte')],
            'date' => '2026-10-20',
            'time' => '10:00',
        ];

        // Act
        $queries = $this->countQueries(fn () => $this->postJson('/api/public/rafael/booking-requests', $payload)->assertCreated());

        // Assert
        // Staff-scoped booking (P4): settings, eligible staff, hours/blocks, lock, client, booking, targeted push users.
        // 0011 T13 adds 1 staff_hour_overrides read per StaffSlotCheck::forDay (src/Domain/Orchestrator/PublicBooking/Support/StaffSlotCheck.php).
        $this->assertLessThanOrEqual(25, $queries, "a booking took {$queries} queries");
    }

    public function test_the_public_staff_filtered_by_service_takes_one_query_more_whatever_the_team_size(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $corte = $this->serviceId($owner, 'Corte');
        $plain = $this->countQueries(fn () => $this->getJson('/api/public/rafael/staff')->assertOk());
        $forOne = $this->countQueries(fn () => $this->getJson("/api/public/rafael/staff?service_ids[]={$corte}")->assertOk());
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner): void {
            foreach (range(1, 4) as $index) {
                $staff = Staff::query()->create(['user_id' => null, 'name' => "Barbeiro {$index}", 'active' => true]);
                SeedStaffSchedule::forStaff($owner->tenant_id, $staff->id);
            }
        });

        // Act
        $forFive = $this->countQueries(fn () => $this->getJson("/api/public/rafael/staff?service_ids[]={$corte}")->assertOk()->assertJsonCount(5));

        // Assert
        $this->assertSame($plain + 1, $forOne, "without services: {$plain} queries; with: {$forOne}");
        $this->assertSame($forOne, $forFive, "1 barber: {$forOne} queries; 5 barbers: {$forFive}");
    }

    public function test_service_staff_list_takes_the_same_queries_whatever_the_team_size(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->asOwner($owner);
        $forOne = $this->countQueries(fn () => $this->getJson('/api/team/service-staff')->assertOk()->assertJsonCount(1));
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner): void {
            foreach (range(1, 4) as $index) {
                $staff = Staff::query()->create(['user_id' => null, 'name' => "Barbeiro {$index}", 'active' => true]);
                SeedStaffSchedule::forStaff($owner->tenant_id, $staff->id);
            }
        });

        // Act
        $forFive = $this->countQueries(fn () => $this->getJson('/api/team/service-staff')->assertOk()->assertJsonCount(5));

        // Assert
        $this->assertSame($forOne, $forFive, "1 barber: {$forOne} queries; 5 barbers: {$forFive}");
    }

    public function test_the_team_list_with_removed_staff_takes_the_same_queries_whatever_the_team_size(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->asOwner($owner);
        $forOne = $this->countQueries(fn () => $this->getJson('/api/team/staff')->assertOk());
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            foreach (range(1, 4) as $index) {
                Staff::query()->create([
                    'user_id' => null, 'name' => "Removido {$index}", 'active' => false,
                    'removed_at' => now(), 'removed_by' => null,
                ]);
            }
        });

        // Act
        $forFive = $this->countQueries(fn () => $this->getJson('/api/team/staff')->assertOk()->assertJsonCount(5));

        // Assert
        $this->assertSame($forOne, $forFive, "1 member: {$forOne} queries; 5 members: {$forFive}");
    }

    public function test_panel_free_times_query_count_is_constant(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $serviceId = $this->serviceId($owner, 'Corte');
        $this->asOwner($owner);
        $url = fn (int $staffId): string => "/api/schedule/free-times?staff_id={$staffId}&date=2026-10-21&service_ids[]={$serviceId}";
        $ownerStaffId = $this->ownerStaffId($owner);
        $this->getJson($url($ownerStaffId))->assertOk();

        // Act
        $forOne = $this->countQueries(fn () => $this->getJson($url($ownerStaffId))->assertOk());
        $lastStaffId = 0;
        for ($i = 0; $i < 4; $i++) {
            $lastStaffId = $this->barberStaff($owner)[1];
        }
        $this->asOwner($owner);
        $forFive = $this->countQueries(fn () => $this->getJson($url($lastStaffId))->assertOk());

        // Assert
        $this->assertSame($forOne, $forFive, "1 barber: {$forOne} queries; 5 barbers: {$forFive}");
    }

    public function test_client_search_is_a_single_query_whatever_the_number_of_matches(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->asOwner($owner);
        $this->bookingRequest($owner, '2026-10-21', '10:00', attributes: ['client_name' => 'Cliente 0', 'client_whatsapp' => '11900000000']);
        $this->getJson('/api/schedule/clients?q=Cliente')->assertOk();
        $forOne = $this->countQueries(fn () => $this->getJson('/api/schedule/clients?q=Cliente')->assertOk()->assertJsonCount(1));
        for ($i = 1; $i < 15; $i++) {
            $this->bookingRequest($owner, '2026-10-21', '10:00', attributes: ['client_name' => "Cliente {$i}", 'client_whatsapp' => '119000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }
        $this->asOwner($owner);

        // Act
        $forMany = $this->countQueries(fn () => $this->getJson('/api/schedule/clients?q=Cliente')->assertOk()->assertJsonCount(10));

        // Assert
        $this->assertSame($forOne, $forMany, "1 match: {$forOne} queries; 10 returned: {$forMany}");
    }

    public function test_hour_overrides_list_takes_the_same_queries_for_one_or_five_overrides(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $url = "/api/team/staff/{$staffId}/hour-overrides";
        $addOverride = function (int $index) use ($owner, $staffId): void {
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffHourOverride::query()->create([
                'staff_id' => $staffId,
                'starts_on' => sprintf('2026-11-%02d', 1 + $index * 2),
                'ends_on' => sprintf('2026-11-%02d', 1 + $index * 2),
                'is_open' => false,
            ]));
        };
        $addOverride(0);
        $this->asOwner($owner);
        $this->getJson($url)->assertOk();
        $forOne = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(1));
        for ($i = 1; $i < 5; $i++) {
            $addOverride($i);
        }
        $this->asOwner($owner);

        // Act
        $forFive = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(5));

        // Assert
        $this->assertSame($forOne, $forFive, "1 override: {$forOne} queries; 5 overrides: {$forFive}");
    }

    public function test_the_ownership_transfer_candidates_take_the_same_queries_whatever_the_team_size(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->barberStaff($owner);
        $this->asOwner($owner);
        $forOne = $this->countQueries(fn () => $this->getJson('/api/organization/ownership-transfer')->assertOk()->assertJsonCount(1, 'candidates'));
        foreach (range(1, 4) as $ignored) {
            $this->barberStaff($owner);
        }

        // Act
        $forFive = $this->countQueries(fn () => $this->getJson('/api/organization/ownership-transfer')->assertOk()->assertJsonCount(5, 'candidates'));

        // Assert
        $this->assertSame($forOne, $forFive, "1 candidate: {$forOne} queries; 5 candidates: {$forFive}");
    }

    public function test_availability_with_returning_barbers_takes_the_same_queries_for_one_or_three(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $cutId = $this->serviceId($owner, 'Corte');
        $lend = function (int $index) use ($owner): void {
            app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner, $index): void {
                $staff = Staff::query()->create(['user_id' => null, 'name' => "Emprestado {$index}", 'active' => false]);
                SeedStaffSchedule::forStaff($owner->tenant_id, $staff->id);
                DB::table('staff_moves')->insert([
                    'organization_id' => Tenant::query()->whereKey($owner->tenant_id)->value('organization_id'),
                    'user_id' => $owner->id, 'from_staff_id' => $staff->id, 'to_staff_id' => $staff->id,
                    'kind' => 'loan', 'status' => 'active', 'starts_on' => '2026-10-19', 'ends_on' => '2027-12-31',
                    'created_by' => $owner->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        };
        // The loans end beyond the booking window, so only the lookup of who is back (not the per-day hours) is measured.
        $lend(1);
        $this->getJson("/api/public/rafael/availability?service_ids[]={$cutId}")->assertOk();
        $forOne = $this->countQueries(fn () => $this->getJson("/api/public/rafael/availability?service_ids[]={$cutId}")->assertOk());
        $lend(2);
        $lend(3);

        // Act
        $forThree = $this->countQueries(fn () => $this->getJson("/api/public/rafael/availability?service_ids[]={$cutId}")->assertOk());

        // Assert
        $this->assertSame($forOne, $forThree, "1 returning barber: {$forOne} queries; 3: {$forThree}");
    }

    public function test_availability_query_count_with_overrides(): void
    {
        // Arrange (a team of three; the overrides fall inside the 7-day window)
        $owner = $this->barbershop();
        $cutId = $this->serviceId($owner, 'Corte');
        $staffIds = [$this->ownerStaffId($owner)];
        foreach (range(1, 2) as $ignored) {
            [, $barberStaffId] = $this->barberStaff($owner);
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $barberStaffId));
            $staffIds[] = $barberStaffId;
        }
        $addOverride = function (int $staffId, string $date, bool $isOpen) use ($owner): void {
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffHourOverride::query()->create([
                'staff_id' => $staffId,
                'starts_on' => $date,
                'ends_on' => $date,
                'is_open' => $isOpen,
                'opens_at' => $isOpen ? '10:00' : null,
                'closes_at' => $isOpen ? '16:00' : null,
            ]));
        };
        $url = "/api/public/rafael/availability?service_ids[]={$cutId}";
        $this->getJson($url)->assertOk();
        $withNone = $this->countQueries(fn () => $this->getJson($url)->assertOk());
        $addOverride($staffIds[0], '2026-10-20', false);
        $withOne = $this->countQueries(fn () => $this->getJson($url)->assertOk());
        foreach (['2026-10-21', '2026-10-22', '2026-10-23', '2026-10-25'] as $index => $date) {
            $addOverride($staffIds[0], $date, $index % 2 === 0);
        }
        $withFive = $this->countQueries(fn () => $this->getJson($url)->assertOk());
        $addOverride($staffIds[1], '2026-10-21', true);
        $addOverride($staffIds[2], '2026-10-22', false);

        // Act
        $withThreeBarbers = $this->countQueries(fn () => $this->getJson($url)->assertOk());

        // Assert
        $this->assertSame(
            [$withNone, $withNone, $withNone],
            [$withOne, $withFive, $withThreeBarbers],
            "0 overrides: {$withNone}; 1: {$withOne}; 5: {$withFive}; 3 barbers with overrides: {$withThreeBarbers}",
        );
    }

    public function test_agenda_grid_query_count_is_constant_by_staff(): void
    {
        // Arrange (owner path; 2026-10-21 is a Wednesday)
        $owner = $this->barbershop();
        $staffIds = [$this->ownerStaffId($owner)];
        $url = '/api/schedule/grid?date=2026-10-21';
        $this->bookingRequest($owner, '2026-10-21', '09:00', BookingStatus::Confirmed);
        $this->asOwner($owner);
        $this->getJson($url)->assertOk();
        $oneBarber = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(1, 'columns'));
        foreach (range(1, 4) as $ignored) {
            [, $barberStaffId] = $this->barberStaff($owner);
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $barberStaffId));
            $staffIds[] = $barberStaffId;
        }
        $this->asOwner($owner);
        $fiveBarbers = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(5, 'columns'));
        foreach (range(1, 19) as $index) {
            $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Pending, attributes: ['staff_id' => $staffIds[$index % 5]]);
        }
        $this->asOwner($owner);
        $twentyBookings = $this->countQueries(fn () => $this->getJson($url)->assertOk());
        foreach ($staffIds as $staffId) {
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => StaffHourOverride::query()->create([
                'staff_id' => $staffId, 'starts_on' => '2026-10-21', 'ends_on' => '2026-10-21',
                'is_open' => true, 'opens_at' => '10:00', 'closes_at' => '16:00',
            ]));
        }
        $this->asOwner($owner);

        // Act
        $fiveOverrides = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonPath('columns.4.opens_at', '10:00'));

        // Assert
        $this->assertSame(
            [$oneBarber, $oneBarber, $oneBarber],
            [$fiveBarbers, $twentyBookings, $fiveOverrides],
            "1 barber, 1 booking, 0 overrides: {$oneBarber}; 5 barbers: {$fiveBarbers}; 20 bookings: {$twentyBookings}; 5 overrides: {$fiveOverrides}",
        );
    }

    public function test_agenda_grid_query_count_is_constant_for_a_barber(): void
    {
        // Arrange (a barber with see_unit_agenda; the owner's staff is switched off, so the unit starts with one barber)
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->whereKey($ownerStaffId)->update(['active' => false]));
        [$barber, $barberStaffId] = $this->barberStaff($owner, seeUnitAgenda: true);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $barberStaffId));
        $url = '/api/schedule/grid?date=2026-10-21';
        $this->bookingRequest($owner, '2026-10-21', '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $barberStaffId]);
        $this->asOwner($barber);
        $this->getJson($url)->assertOk();
        $oneBarber = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(1, 'columns'));
        foreach (range(1, 4) as $ignored) {
            [, $colleagueId] = $this->barberStaff($owner);
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $colleagueId));
            $this->bookingRequest($owner, '2026-10-21', '09:00', BookingStatus::Confirmed, attributes: ['staff_id' => $colleagueId]);
        }
        $this->asOwner($barber);

        // Act
        $fiveBarbers = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(5, 'columns'));

        // Assert
        $this->assertSame($oneBarber, $fiveBarbers, "1 barber: {$oneBarber} queries; 5 barbers: {$fiveBarbers}");
    }

    public function test_public_staff_with_photos_takes_the_same_queries_whatever_the_team_size(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->givePhotoToEveryStaff($owner);
        $forOne = $this->countQueries(fn () => $this->getJson('/api/public/rafael/staff')->assertOk()->assertJsonCount(1));
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner): void {
            foreach (range(1, 4) as $index) {
                $staff = Staff::query()->create([
                    'user_id' => null,
                    'name' => "Barbeiro {$index}",
                    'active' => true,
                    'avatar_image_id' => $this->seedImageId($owner),
                ]);
                SeedStaffSchedule::forStaff($owner->tenant_id, $staff->id);
            }
        });

        // Act
        $forFive = $this->countQueries(fn () => $this->getJson('/api/public/rafael/staff')->assertOk()->assertJsonCount(5));

        // Assert
        $this->assertSame($forOne, $forFive, "1 barber with photo: {$forOne} queries; 5 barbers: {$forFive}");
    }

    public function test_the_slug_check_takes_one_query_even_when_many_links_are_taken(): void
    {
        // Arrange
        foreach (['studio', 'studio-2', 'studio-3', 'studio-4'] as $slug) {
            $this->barbershop($slug);
        }

        // Act
        $queries = $this->countQueries(fn () => $this->getJson('/api/sign-up/slug?slug=studio')
            ->assertOk()->assertJsonPath('available', false)->assertJsonPath('suggestion', 'studio-5'));

        // Assert
        $this->assertSame(1, $queries);
    }

    public function test_the_brand_page_takes_the_same_queries_for_two_or_five_units(): void
    {
        // Arrange
        $this->brandWithUnits(2, 'marca-duas');
        $forTwo = $this->countQueries(fn () => $this->getJson('/api/public/brand/marca-duas')->assertOk()->assertJsonCount(2, 'units'));
        $this->brandWithUnits(5, 'marca-cinco');

        // Act
        $forFive = $this->countQueries(fn () => $this->getJson('/api/public/brand/marca-cinco')->assertOk()->assertJsonCount(5, 'units'));

        // Assert
        $this->assertSame($forTwo, $forFive, "2 units: {$forTwo} queries; 5 units: {$forFive}");
    }

    public function test_the_brand_report_takes_the_same_queries_for_two_or_six_units(): void
    {
        // Arrange
        $two = $this->brandOwnerWithUnits(2, 'marca-duas');
        $six = $this->brandOwnerWithUnits(6, 'marca-seis');
        $url = '/api/finance/brand/report?from=2026-10-01&to=2026-10-31';

        // Act
        $this->asOwner($two);
        $forTwo = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(2, 'units'));
        $this->asOwner($six);
        $forSix = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(6, 'units'));

        // Assert
        $this->assertSame($forTwo, $forSix, "2 units: {$forTwo} queries; 6 units: {$forSix}");
    }

    public function test_closing_a_twenty_item_tab_stays_within_budget(): void
    {
        // Arrange: 1 service + 19 products. No commission rule, so the percent takes its two lookups (worst case).
        $owner = $this->barbershop();
        $tabId = $this->openTabWithProducts($owner, 19);
        $this->asOwner($owner);

        // Act: only CloseTab, with nothing cached from the Arrange (the tenant's timezone is read here).
        $this->app->forgetScopedInstances();
        $closed = null;
        $queries = $this->countQueries(function () use ($owner, $tabId, &$closed): void {
            $closed = app(CurrentTenant::class)->run($owner->tenant_id, fn (): ClosedTabData => app(CloseTab::class)->handle(new TabIdData(id: $tabId)));
        });

        // Assert
        $this->assertFalse($closed->already_closed);
        $this->assertCount(20, $closed->tab->items);
        $this->assertSame(5000 + 19 * 1000, $closed->revenue_in_cents);
        $this->assertLessThanOrEqual(15, $queries, "Closing a 20-item tab took {$queries} queries");
    }

    public function test_closing_the_tab_of_a_reassigned_appointment_stays_within_budget(): void
    {
        // Arrange: 1 service + 19 products; the appointment goes to another barber after the tab was opened.
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $tabId = $this->openTabWithProducts($owner, 19);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => BookingRequest::query()->sole()->update(['staff_id' => $staffId]));
        $this->asOwner($owner);

        // Act: only CloseTab, with nothing cached from the Arrange.
        $this->app->forgetScopedInstances();
        $closed = null;
        $queries = $this->countQueries(function () use ($owner, $tabId, &$closed): void {
            $closed = app(CurrentTenant::class)->run($owner->tenant_id, fn (): ClosedTabData => app(CloseTab::class)->handle(new TabIdData(id: $tabId)));
        });

        // Assert
        $this->assertFalse($closed->already_closed);
        $this->assertCount(20, $closed->tab->items);
        $this->assertSame($staffId, $closed->tab->staff_id);
        $this->assertLessThanOrEqual(15, $queries, "Closing the tab of a reassigned appointment took {$queries} queries");
    }

    /** ACN17: while the tab closes, the appointment is read once (with the lock) and written once. */
    public function test_closing_a_tab_reads_the_appointment_once(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openTabWithProducts($owner, 19);
        $this->asOwner($owner);

        // Act: the SQL of CloseTab only, with nothing cached from the Arrange.
        $this->app->forgetScopedInstances();
        $statements = [];
        DB::listen(function (QueryExecuted $query) use (&$statements): void {
            $statements[] = $query->sql;
        });
        $closed = app(CurrentTenant::class)->run($owner->tenant_id, fn (): ClosedTabData => app(CloseTab::class)->handle(new TabIdData(id: $tabId)));
        DB::getEventDispatcher()?->forget(QueryExecuted::class);

        // Assert
        $this->assertFalse($closed->already_closed);
        $reads = array_values(array_filter($statements, static fn (string $sql): bool => str_starts_with($sql, 'select') && str_contains($sql, 'from "booking_requests"')));
        $writes = array_values(array_filter($statements, static fn (string $sql): bool => str_starts_with($sql, 'update "booking_requests"')));
        $this->assertSame(1, count($reads), 'Reads of booking_requests: '.implode(' | ', $reads));
        $this->assertSame(1, count($writes), 'Writes on booking_requests: '.implode(' | ', $writes));
    }

    /** ACN18: closing does not grow with the items, and the tab discount costs exactly one query more (ADR 0004). */
    public function test_closing_costs_the_same_for_two_or_twenty_items_and_one_query_more_with_a_tab_discount(): void
    {
        // Arrange: four barbershops, a 2-item and a 20-item tab each; two of them with 10% off the whole tab.
        $cases = [];
        foreach ([['plain-two', 1, false], ['plain-twenty', 19, false], ['off-two', 1, true], ['off-twenty', 19, true]] as [$slug, $productCount, $discounted]) {
            $owner = $this->barbershop($slug);
            $tabId = $this->openTabWithProducts($owner, $productCount);
            if ($discounted) {
                app(CurrentTenant::class)->run($owner->tenant_id, fn () => app(ApplyTabDiscount::class)->handle(
                    new ApplyTabDiscountData(tab_id: $tabId, percent: 10),
                ));
            }
            $cases[$slug] = [$owner, $tabId];
        }

        // Act: each closing measured on its own, with nothing cached from the Arrange.
        $queries = [];
        $revenues = [];
        foreach ($cases as $slug => [$owner, $tabId]) {
            $this->asOwner($owner);
            $this->app->forgetScopedInstances();
            $closed = null;
            $queries[$slug] = $this->countQueries(function () use ($owner, $tabId, &$closed): void {
                $closed = app(CurrentTenant::class)->run($owner->tenant_id, fn (): ClosedTabData => app(CloseTab::class)->handle(new TabIdData(id: $tabId)));
            });
            $revenues[$slug] = $closed->revenue_in_cents;
        }

        // Assert: the discount really entered, and the counts are compared with each other, never with a loose ceiling.
        $this->assertSame(
            ['plain-two' => 6000, 'plain-twenty' => 24000, 'off-two' => 5400, 'off-twenty' => 21600],
            $revenues,
            'The 10% tab discount did not reach the revenue',
        );
        $this->assertSame($queries['plain-two'], $queries['plain-twenty'], "2 items: {$queries['plain-two']} queries; 20 items: {$queries['plain-twenty']}");
        $this->assertSame($queries['off-two'], $queries['off-twenty'], "2 items with discount: {$queries['off-two']} queries; 20 items with discount: {$queries['off-twenty']}");
        $this->assertSame($queries['plain-twenty'] + 1, $queries['off-twenty'], "Without discount: {$queries['plain-twenty']} queries; with discount: {$queries['off-twenty']}");
        $this->assertLessThanOrEqual(15, $queries['off-twenty'], "Closing a 20-item tab with a discount took {$queries['off-twenty']} queries");
    }

    /** AC42: the cash register costs nothing when the tab closes, because the cash joined it when it was received. */
    public function test_closing_a_tab_costs_the_same_with_an_open_cash_session(): void
    {
        // Arrange: the same 20-item tab paid in cash in two units; only one has the register open, with the payment
        // already linked to it.
        [$withCashier, $withoutCashier] = [$this->barbershop('rafael'), $this->barbershop('navalha')];
        $tabIds = [$this->openTabWithProducts($withCashier, 19), $this->openTabWithProducts($withoutCashier, 19)];
        $sessionId = app(CurrentTenant::class)->run($withCashier->tenant_id, fn (): int => (int) $this->cashSession('2026-10-19')->id);
        foreach ([[$withCashier, $tabIds[0], $sessionId], [$withoutCashier, $tabIds[1], null]] as [$owner, $tabId, $cashSessionId]) {
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => TabPayment::query()->create([
                'tab_id' => $tabId, 'method' => PaymentMethod::Cash, 'amount_in_cents' => 3500, 'cash_session_id' => $cashSessionId,
            ]));
        }

        // Act: only CloseTab, with nothing cached from the Arrange.
        $counts = [];
        $closings = [];
        foreach ([[$withCashier, $tabIds[0]], [$withoutCashier, $tabIds[1]]] as $index => [$owner, $tabId]) {
            $this->asOwner($owner);
            $this->app->forgetScopedInstances();
            $counts[$index] = $this->countQueries(function () use ($owner, $tabId, $index, &$closings): void {
                $closings[$index] = app(CurrentTenant::class)->run($owner->tenant_id, fn (): ClosedTabData => app(CloseTab::class)->handle(new TabIdData(id: $tabId)));
            });
        }

        // Assert
        $this->assertSame([$sessionId, null], array_map(static fn (ClosedTabData $closed): ?int => $closed->tab->payments[0]->cash_session_id, $closings));
        $this->assertSame($counts[1], $counts[0], "With an open cash session: {$counts[0]} queries; without: {$counts[1]}");
        $this->assertLessThanOrEqual(15, $counts[0], "Closing a 20-item tab with an open cash session took {$counts[0]} queries");
    }

    /** AC42: the cash register is read once, with a lock, and only for cash. */
    public function test_cash_payment_costs_one_query_more_than_pix(): void
    {
        // Arrange: two units with the same open tab and the register open; one is paid by pix, the other in cash.
        [$byPix, $byCash] = [$this->barbershop('rafael'), $this->barbershop('navalha')];
        $tabIds = [];
        foreach ([$byPix, $byCash] as $owner) {
            $tabIds[] = $this->openTabWithProducts($owner, 0);
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => $this->cashSession('2026-10-19'));
        }

        // Act: only RecordTabPayment, with nothing cached from the Arrange.
        $counts = [];
        $paid = [];
        foreach ([[$byPix, $tabIds[0], PaymentMethod::Pix], [$byCash, $tabIds[1], PaymentMethod::Cash]] as $index => [$owner, $tabId, $method]) {
            $this->asOwner($owner);
            $this->app->forgetScopedInstances();
            $counts[$index] = $this->countQueries(function () use ($owner, $tabId, $method, $index, &$paid): void {
                $paid[$index] = app(CurrentTenant::class)->run($owner->tenant_id, fn () => app(RecordTabPayment::class)->handle(
                    new TabIdData(id: $tabId),
                    new RecordTabPaymentData(method: $method, amount_in_cents: 3500, card_kind: null, card_brand: null),
                )->payments[0]->cash_session_id);
            });
        }

        // Assert
        $this->assertNull($paid[0]);
        $this->assertNotNull($paid[1]);
        $this->assertSame($counts[0] + 1, $counts[1], "Pix: {$counts[0]} queries; cash: {$counts[1]}");
    }

    /** AC62: "Concluir com pagamento" in cash reads the cash register once more than by pix, and nothing else. */
    public function test_paid_completion_in_cash_costs_one_query_more_than_in_pix(): void
    {
        // Arrange: two units with the same confirmed appointment of one service today and the register open.
        [$byPix, $byCash] = [$this->barbershop('rafael'), $this->barbershop('navalha')];
        $bookings = [];
        foreach ([$byPix, $byCash] as $owner) {
            $bookings[] = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => $this->cashSession('2026-10-19'));
        }

        // Act: the whole route, with nothing cached from the Arrange.
        $counts = [];
        $paid = [];
        foreach ([[$byPix, $bookings[0], 'pix'], [$byCash, $bookings[1], 'cash']] as $index => [$owner, $booking, $method]) {
            $this->asOwner($owner);
            $this->app->forgetScopedInstances();
            $counts[$index] = $this->countQueries(function () use ($booking, $method): void {
                $this->postJson("/api/schedule/requests/{$booking->id}/complete-with-payment", ['method' => $method])
                    ->assertSuccessful()
                    ->assertJsonPath('price_in_cents', 5000);
            });
            $paid[$index] = app(CurrentTenant::class)->run(
                $owner->tenant_id,
                fn (): ?int => TabPayment::query()->sole()->cash_session_id,
            );
        }

        // Assert: the extra query is the locked read of the open session, which only cash does.
        $this->assertNull($paid[0]);
        $this->assertNotNull($paid[1]);
        $this->assertSame($counts[0] + 1, $counts[1], "Pix: {$counts[0]} queries; cash: {$counts[1]}");
    }

    public function test_open_tabs_list_takes_the_same_queries_whatever_the_count(): void
    {
        // Arrange: each unit has a barber with 1 or 30 open tabs of their own appointments.
        [$one, $thirty] = [$this->barbershop(), $this->barbershop('navalha')];
        [$oneBarber, $thirtyBarber] = [$this->barberWithOpenTabs($one, 1), $this->barberWithOpenTabs($thirty, 30)];
        $url = '/api/sales/tabs?status=open';

        // Act
        $queries = [];
        foreach (['owner' => [$one, $thirty], 'barber' => [$oneBarber, $thirtyBarber]] as $role => $users) {
            foreach ([1, 30] as $index => $count) {
                $this->asOwner($users[$index]);
                $this->app->forgetScopedInstances();
                $queries[$role][$count] = $this->countQueries(fn () => $this->getJson($url)->assertOk()
                    ->assertJsonCount($count)->assertJsonCount(1, '0.items')->assertJsonCount(1, '0.payments'));
            }
        }

        // Assert
        foreach ($queries as $role => $byCount) {
            $this->assertSame($byCount[1], $byCount[30], "{$role}: 1 tab, {$byCount[1]} queries; 30 tabs, {$byCount[30]}");
        }
    }

    public function test_history_query_count_is_unchanged(): void
    {
        // Arrange: one barbershop with a row from before the tabs, another with 20 rows written by closed tabs.
        [$legacy, $withTabs] = [$this->barbershop(), $this->barbershop('navalha')];
        app(CurrentTenant::class)->run($legacy->tenant_id, fn () => RevenueEntry::query()->create([
            'date' => '2026-10-19', 'time' => '08:00', 'client_name' => 'Ana', 'service_name' => 'Corte',
            'price_in_cents' => 5000, 'cost_in_cents' => 600,
        ]));
        $this->asOwner($withTabs);
        for ($index = 0; $index < 20; $index++) {
            $booking = $this->bookingRequest($withTabs, '2026-10-19', sprintf('%02d:%02d', 9 + intdiv($index, 4), ($index % 4) * 15), BookingStatus::Confirmed);
            $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();
        }
        $tabRows = app(CurrentTenant::class)->run($withTabs->tenant_id, fn (): int => RevenueEntry::query()->whereNotNull('tab_id')->count());
        $url = '/api/finance/history?from=2026-10-01&to=2026-10-31';

        // Act
        $this->asOwner($legacy);
        $forLegacy = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(1, 'items'));
        $this->asOwner($withTabs);
        $forTabs = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(20, 'items'));

        // Assert
        $this->assertSame(20, $tabRows);
        $this->assertSame($forLegacy, $forTabs, "1 legacy row: {$forLegacy} queries; 20 tab rows: {$forTabs}");
    }

    public function test_current_cashier_takes_the_same_queries_whatever_the_movements(): void
    {
        // Arrange
        [$one, $fifty] = [$this->cashierOwner('rafael', movements: 1), $this->cashierOwner('navalha', movements: 50)];
        $url = '/api/cashier/current';

        // Act
        $this->asOwner($one);
        $forOne = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(1, 'session.movements'));
        $this->asOwner($fifty);
        $forFifty = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(50, 'session.movements'));

        // Assert
        $this->assertSame($forOne, $forFifty, "1 movement: {$forOne} queries; 50 movements: {$forFifty}");
    }

    public function test_cashier_history_takes_the_same_queries_whatever_the_count(): void
    {
        // Arrange: both have the open session, the only one whose cash sales are computed on reading.
        [$one, $thirty] = [$this->cashierOwner('rafael', movements: 4), $this->cashierOwner('navalha', movements: 4, closedSessions: 29)];
        $url = '/api/cashier/sessions?from=2026-10-01&to=2026-10-31';

        // Act
        $this->asOwner($one);
        $forOne = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(1, 'items'));
        $this->asOwner($thirty);
        $forThirty = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(30, 'items'));

        // Assert
        $this->assertSame($forOne, $forThirty, "1 session: {$forOne} queries; 30 sessions: {$forThirty}");
    }

    public function test_cashier_detail_takes_the_same_queries_whatever_the_sales(): void
    {
        // Arrange: the open session of each unit, with 1 or 30 cash sales, each one on a tab of its own.
        [$one, $thirty] = [$this->cashierOwner('rafael', movements: 4, cashSales: 1), $this->cashierOwner('navalha', movements: 4, cashSales: 30)];
        [$oneUrl, $thirtyUrl] = [$this->openSessionUrl($one), $this->openSessionUrl($thirty)];

        // Act
        $this->asOwner($one);
        $forOne = $this->countQueries(fn () => $this->getJson($oneUrl)->assertOk()->assertJsonCount(1, 'cash_payments'));
        $this->asOwner($thirty);
        $forThirty = $this->countQueries(fn () => $this->getJson($thirtyUrl)->assertOk()->assertJsonCount(30, 'cash_payments'));

        // Assert
        $this->assertSame($forOne, $forThirty, "1 sale: {$forOne} queries; 30 sales: {$forThirty}");
    }

    public function test_cashier_movements_take_the_same_queries_whatever_the_count(): void
    {
        // Arrange
        [$one, $fifty] = [$this->cashierOwner('rafael', movements: 1), $this->cashierOwner('navalha', movements: 50)];
        $url = '/api/cashier/movements?from=2026-10-01&to=2026-10-31';

        // Act
        $this->asOwner($one);
        $forOne = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(1, 'items'));
        $this->asOwner($fifty);
        $forFifty = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(50, 'items'));

        // Assert
        $this->assertSame($forOne, $forFifty, "1 movement: {$forOne} queries; 50 movements: {$forFifty}");
    }

    public function test_the_barbershop_export_takes_the_same_queries_whatever_the_cash_sessions(): void
    {
        // Arrange
        [$one, $thirty] = [$this->cashierOwner('rafael', movements: 4), $this->cashierOwner('navalha', movements: 4, closedSessions: 29)];
        $url = '/api/account/export';

        // Act
        $this->asOwner($one);
        $forOne = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(1, 'cashier'));
        $this->asOwner($thirty);
        $forThirty = $this->countQueries(fn () => $this->getJson($url)->assertOk()->assertJsonCount(30, 'cashier'));

        // Assert
        $this->assertSame($forOne, $forThirty, "1 session: {$forOne} queries; 30 sessions: {$forThirty}");
    }

    /**
     * An owner with an open cash session of today, plus `$closedSessions` closed ones, each with `$movements` movements.
     * The kinds take turns starting with an advance, so even a single movement reads the names of the barbers (one
     * query, skipped when no movement has a barber); the advances alternate between two barbers.
     */
    private function cashierOwner(string $slug, int $movements, int $closedSessions = 0, int $cashSales = 0): User
    {
        $owner = $this->barbershop($slug);
        $staffIds = [$this->barberStaff($owner)[1], $this->barberStaff($owner)[1]];
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($staffIds, $movements, $closedSessions, $cashSales): void {
            $sessions = [$this->cashSession('2026-10-19')];
            for ($index = 0; $index < $closedSessions; $index++) {
                $sessions[] = $this->cashSession('2026-10-18', [
                    'status' => CashSessionStatus::Closed, 'open_guard' => null, 'closed_at' => now(), 'closed_by' => 1,
                    'expected_in_cents' => 0, 'counted_in_cents' => 0, 'difference_in_cents' => 0, 'carry_over_in_cents' => 0,
                ]);
            }
            $kinds = [CashMovementKind::Advance, CashMovementKind::Supply, CashMovementKind::Withdrawal, CashMovementKind::Expense];
            foreach ($sessions as $session) {
                for ($index = 0; $index < $movements; $index++) {
                    $kind = $kinds[$index % 4];
                    CashMovement::query()->create([
                        'cash_session_id' => $session->id, 'kind' => $kind, 'amount_in_cents' => 1000,
                        'staff_id' => $kind === CashMovementKind::Advance ? $staffIds[intdiv($index, 4) % 2] : null,
                        'occurred_on' => $session->business_date->toDateString(), 'created_by' => 1,
                    ]);
                }
            }
            for ($index = 0; $index < $cashSales; $index++) {
                $tab = Tab::query()->create([
                    'client_name' => "Client {$index}", 'status' => TabStatus::Open, 'date' => '2026-10-19',
                ]);
                TabPayment::query()->create([
                    'tab_id' => $tab->id, 'method' => PaymentMethod::Cash, 'amount_in_cents' => 1000,
                    'cash_session_id' => $sessions[0]->id,
                ]);
            }
        });

        return $owner;
    }

    /** The detail route of the open cash session of the unit. */
    private function openSessionUrl(User $owner): string
    {
        $id = app(CurrentTenant::class)->run(
            $owner->tenant_id,
            static fn (): int => (int) CashSession::query()->open()->value('id'),
        );

        return "/api/cashier/sessions/{$id}";
    }

    /** The open tab of a confirmed appointment of today: its service plus `$productCount` products of R$ 10. */
    private function openTabWithProducts(User $owner, int $productCount): int
    {
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);

        return app(CurrentTenant::class)->run($owner->tenant_id, function () use ($booking, $productCount): int {
            $tabId = app(OpenTabForBooking::class)->handle(new BookingRequestIdData(id: $booking->id))->id;
            for ($index = 1; $index <= $productCount; $index++) {
                TabItem::query()->create([
                    'tab_id' => $tabId, 'kind' => TabItemKind::Product, 'ref_id' => $index, 'name' => "Product {$index}",
                    'quantity' => 1, 'list_price_in_cents' => 1000, 'charged_in_cents' => 1000,
                ]);
            }

            return $tabId;
        });
    }

    /** A barber of the unit with `$count` open tabs, each with its service and one payment. */
    private function barberWithOpenTabs(User $owner, int $count): User
    {
        [$barber, $staffId] = $this->barberStaff($owner);
        for ($index = 0; $index < $count; $index++) {
            $startsAt = sprintf('%02d:%02d', 9 + intdiv($index, 4), ($index % 4) * 15);
            $booking = $this->bookingRequest($owner, '2026-10-19', $startsAt, BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => TabPayment::query()->create([
                'tab_id' => app(OpenTabForBooking::class)->handle(new BookingRequestIdData(id: $booking->id))->id,
                'method' => PaymentMethod::Pix, 'amount_in_cents' => 5000,
            ]));
        }

        return $barber;
    }

    private function brandWithUnits(int $unitCount, string $orgSlug): void
    {
        $organization = Organization::factory()->create([
            'slug' => $orgSlug,
            'name' => $orgSlug,
            'type' => OrganizationType::MultiUnit,
        ]);
        for ($index = 0; $index < $unitCount; $index++) {
            $slug = $index === 0 ? $orgSlug : "{$orgSlug}-{$index}";
            $tenant = Tenant::factory()->create([
                'organization_id' => $organization->id,
                'is_main' => $index === 0,
                'slug' => $slug,
                'name' => $slug,
                'active' => true,
            ]);
            app(CurrentTenant::class)->run($tenant->id, function () use ($slug): void {
                app(CreateDefaultSettings::class)->handle(new DefaultSettingsData(name: $slug));
                ProfileSettings::query()->firstOrFail()->update([
                    'address_zip_code' => '01304001',
                    'address_street' => 'Rua Augusta',
                    'address_number' => (string) (1000 + strlen($slug)),
                    'address_district' => 'Consolação',
                    'address_city' => 'São Paulo',
                    'address_state' => 'SP',
                ]);
            });
        }
    }

    /** A brand owner whose organization has `$unitCount` units, each with one concluded sale. */
    private function brandOwnerWithUnits(int $unitCount, string $slug): User
    {
        $owner = $this->barbershop($slug);
        $organizationId = (int) $owner->organization_id;
        for ($index = 0; $index < $unitCount; $index++) {
            $unitOwner = $index === 0 ? $owner : $this->barbershop("{$slug}-{$index}");
            Tenant::query()->whereKey($unitOwner->tenant_id)->update(['organization_id' => $organizationId, 'is_main' => $index === 0]);
            app(CurrentTenant::class)->run($unitOwner->tenant_id, fn () => RevenueEntry::query()->create([
                'date' => '2026-10-05', 'time' => '10:00', 'client_name' => 'Ana', 'service_name' => 'Corte',
                'price_in_cents' => 5000, 'cost_in_cents' => 600,
            ]));
        }

        return $owner;
    }

    private function asOwner(User $owner): void
    {
        $this->app['auth']->forgetGuards();
        Passport::actingAs($owner);
    }

    private function clientWithBookingsAt(int $barbershops, string $email): Client
    {
        $client = Client::factory()->registered()->create(['email' => $email]);
        for ($index = 0; $index < $barbershops; $index++) {
            $owner = $this->barbershop(str_replace(['@', '.'], '-', $email)."-{$index}");
            $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Confirmed, attributes: ['client_id' => $client->id]);
        }

        return $client;
    }

    private function remindableBookings(User $owner, int $count): void
    {
        for ($index = 0; $index < $count; $index++) {
            $client = Client::factory()->create();
            $this->bookingRequest($owner, '2026-10-20', sprintf('%02d:%02d', 7 + intdiv($index, 4), ($index % 4) * 15), BookingStatus::Confirmed, attributes: [
                'client_email' => $client->email,
                'client_id' => $client->id,
            ]);
        }
    }

    private function asClient(Client $client): static
    {
        $this->app['auth']->forgetGuards();
        Passport::actingAs($client, [], 'client');

        return $this;
    }

    private function countQueries(Closure $callback): int
    {
        $count = 0;
        DB::listen(function () use (&$count): void {
            $count++;
        });
        $callback();
        DB::getEventDispatcher()?->forget(QueryExecuted::class);

        return $count;
    }

    private function givePhotoToEveryStaff(User $owner): void
    {
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner): void {
            foreach (Staff::query()->where('active', true)->get() as $staff) {
                $staff->update(['avatar_image_id' => $this->seedImageId($owner)]);
            }
        });
    }

    private function seedImageId(User $owner): int
    {
        return (int) app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner): int {
            return Image::query()->create([
                'path' => "tenants/{$owner->tenant_id}/images/barbeiro-".uniqid().'.webp',
                'mime' => 'image/webp',
                'size' => 10,
                'width' => 100,
                'height' => 100,
            ])->id;
        });
    }
}

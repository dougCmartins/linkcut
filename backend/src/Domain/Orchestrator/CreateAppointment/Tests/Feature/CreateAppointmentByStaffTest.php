<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Tests\Feature;

use Domain\Client\Models\Client;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Notification\Enums\BookingEmailKind;
use Domain\Notification\Jobs\SendPushToClient;
use Domain\Notification\Jobs\SendPushToTenant;
use Domain\Notification\Jobs\SendPushToUsers;
use Domain\Notification\Notifications\BookingEmailNotification;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Actions\ListRemindableBookings;
use Domain\Schedule\Data\ReminderWindowData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\BookingSettings;
use Domain\Settings\Models\Service;
use Domain\Settings\Support\PublicSettingsCache;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffBusinessHour;
use Domain\Team\Models\StaffHourOverride;
use Domain\Team\Models\StaffTimeBlock;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 2026-10-19 is a Monday; "now" is 10:00 that day. Owner hours: Mon-Fri 09-19, Sat 09-14, Sun closed.
 * Corte = 45 min (R$ 50), Barba = 30 min (R$ 40).
 */
final class CreateAppointmentByStaffTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
        Queue::fake();
    }

    /** @param array<string, mixed> $overrides */
    private function payload(User $owner, ?int $staffId = null, array $overrides = []): array
    {
        return [
            'staff_id' => $staffId ?? $this->ownerStaffId($owner),
            'service_ids' => [$this->serviceId($owner, 'Corte')],
            'date' => '2026-10-21',
            'time' => '10:00',
            'client_name' => 'Maria Lima',
            'client_whatsapp' => '(11) 91234-5678',
            'client_email' => 'maria@example.com',
            ...$overrides,
        ];
    }

    /**
     * A barber of the unit with the unit's hours and services copied onto them.
     *
     * @return array{0: User, 1: int}
     */
    private function workingBarber(User $owner): array
    {
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->inTenant($owner, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $staffId));

        return [$barber, $staffId];
    }

    private function bookingCount(): int
    {
        return BookingRequest::withoutGlobalScopes()->count();
    }

    private function inTenant(User $owner, callable $callback): mixed
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, $callback);
    }

    public function test_owner_creates_a_confirmed_appointment(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $payload = $this->payload($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $payload);

        // Assert
        $response->assertCreated()
            ->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('staff_id', $payload['staff_id'])
            ->assertJsonPath('duration_minutes', 45)
            ->assertJsonPath('starts_at', '10:00')
            ->assertJsonPath('ends_at', '10:45')
            ->assertJsonPath('client_whatsapp', '11912345678')
            ->assertJsonPath('is_fit_in', false);
        $row = BookingRequest::withoutGlobalScopes()->sole();
        $this->assertSame($owner->tenant_id, $row->tenant_id);
        $this->assertSame($owner->id, $row->created_by_user_id);
        $this->assertFalse($row->is_fit_in);
        $this->assertSame(BookingStatus::Confirmed, $row->status);
    }

    /** @return array<string, array{0: BookingStatus}> */
    public static function blockingStatuses(): array
    {
        return [
            'pending' => [BookingStatus::Pending],
            'confirmed' => [BookingStatus::Confirmed],
            'completed' => [BookingStatus::Completed],
        ];
    }

    #[DataProvider('blockingStatuses')]
    public function test_overlapping_booking_is_refused(BookingStatus $status): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->bookingRequest($owner, '2026-10-21', '10:00', $status);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['time' => '10:30']));

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame(1, $this->bookingCount());
        $this->assertNull(Client::query()->where('email', 'maria@example.com')->first());
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> case, date, time */
    public static function unavailableCases(): array
    {
        return [
            'outside the hours' => ['hours', '2026-10-21', '08:00'],
            'closed day' => ['closed', '2026-10-25', '10:00'],
            'inside the break' => ['break', '2026-10-21', '12:00'],
            'inside a block' => ['block', '2026-10-21', '15:00'],
            'weekday not allowed for the service' => ['weekday', '2026-10-21', '10:00'],
        ];
    }

    #[DataProvider('unavailableCases')]
    public function test_outside_availability_is_refused(string $case, string $date, string $time): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->inTenant($owner, function () use ($case, $staffId): void {
            if ($case === 'break') {
                StaffBusinessHour::query()->where('staff_id', $staffId)->where('weekday', 3)->update(['break_starts_at' => '12:00', 'break_ends_at' => '13:00']);
            }
            if ($case === 'block') {
                StaffTimeBlock::query()->create(['staff_id' => $staffId, 'starts_at' => '2026-10-21 15:00', 'ends_at' => '2026-10-21 16:00']);
            }
            if ($case === 'weekday') {
                Service::query()->where('name', 'Corte')->update(['available_weekdays' => json_encode([2])]);
                app(PublicSettingsCache::class)->forget();
            }
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => $date, 'time' => $time]));

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame(0, $this->bookingCount());
        $this->assertNull(Client::query()->where('email', 'maria@example.com')->first());
    }

    public function test_creation_follows_the_override(): void
    {
        // Arrange (Sunday 25 opened 09–12; Wednesday 21 narrowed to 10–16)
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $this->inTenant($owner, function () use ($staffId): void {
            StaffHourOverride::query()->create(['staff_id' => $staffId, 'starts_on' => '2026-10-25', 'ends_on' => '2026-10-25', 'is_open' => true, 'opens_at' => '09:00', 'closes_at' => '12:00']);
            StaffHourOverride::query()->create(['staff_id' => $staffId, 'starts_on' => '2026-10-21', 'ends_on' => '2026-10-21', 'is_open' => true, 'opens_at' => '10:00', 'closes_at' => '16:00']);
        });
        $this->actingAsOwner($owner);

        // Act
        $insideOverride = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => '2026-10-25', 'time' => '09:00']));
        $weeklyOnly = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => '2026-10-21', 'time' => '09:00', 'client_email' => 'outra@example.com']));

        // Assert
        $insideOverride->assertCreated()->assertJsonPath('date', '2026-10-25')->assertJsonPath('starts_at', '09:00');
        $weeklyOnly->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame(1, $this->bookingCount());
    }

    public function test_vacation_blocks_creation(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->inTenant($owner, function (): void {
            BookingSettings::query()->update(['vacation_enabled' => true, 'vacation_starts_on' => '2026-10-21', 'vacation_ends_on' => '2026-10-23']);
            app(PublicSettingsCache::class)->forget();
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner));

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame(0, $this->bookingCount());
        $this->assertNull(Client::query()->where('email', 'maria@example.com')->first());
    }

    public function test_past_date_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => '2026-10-16']));

        // Assert
        $response->assertUnprocessable()->assertJsonPath('code', 'DATE_IN_THE_PAST');
        $this->assertSame(0, $this->bookingCount());
        $this->assertSame(0, Client::query()->count());
    }

    public function test_started_time_of_today_is_allowed(): void
    {
        // Arrange (now is 10:00; 09:30 already started)
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => '2026-10-19', 'time' => '09:30']));

        // Assert
        $response->assertCreated()->assertJsonPath('date', '2026-10-19')->assertJsonPath('starts_at', '09:30');
    }

    public function test_panel_ignores_the_public_booking_window(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->inTenant($owner, function (): void {
            BookingSettings::query()->update(['booking_window_days' => 7]);
            app(PublicSettingsCache::class)->forget();
        });
        $this->actingAsOwner($owner);

        // Act (2026-12-18 is a Friday, 60 days ahead)
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => '2026-12-18']));

        // Assert
        $response->assertCreated()->assertJsonPath('date', '2026-12-18');
    }

    public function test_barber_creates_on_own_agenda(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->workingBarber($owner);
        Passport::actingAs($barber);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, $staffId));

        // Assert
        $response->assertCreated()->assertJsonPath('staff_id', $staffId)->assertJsonPath('status', 'confirmed');
        $this->assertSame($barber->id, BookingRequest::withoutGlobalScopes()->sole()->created_by_user_id);
    }

    public function test_barber_cannot_create_for_a_colleague(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        [, $colleagueStaffId] = $this->barberStaff($owner);
        Passport::actingAs($barber);

        // Act
        $forColleague = $this->postJson('/api/schedule/appointments', $this->payload($owner, $colleagueStaffId));
        $forOwner = $this->postJson('/api/schedule/appointments', $this->payload($owner));

        // Assert
        $forColleague->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $forOwner->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $this->assertSame(0, $this->bookingCount());
    }

    public function test_barber_without_staff_in_the_unit_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaffId = $this->ownerStaffId($owner);
        $noStaff = User::factory()->create(['tenant_id' => $owner->tenant_id, 'organization_id' => $owner->organization_id, 'role' => UserRole::Barber]);
        $other = $this->barbershop('outra');
        $elsewhere = User::factory()->create(['tenant_id' => $owner->tenant_id, 'organization_id' => $owner->organization_id, 'role' => UserRole::Barber]);
        $this->inTenant($other, fn () => Staff::query()->create(['user_id' => $elsewhere->id, 'name' => 'Fora', 'active' => true]));

        // Act
        Passport::actingAs($noStaff);
        $withoutRecord = $this->postJson('/api/schedule/appointments', $this->payload($owner, $ownerStaffId));
        $this->app['auth']->forgetGuards();
        Passport::actingAs($elsewhere);
        $otherUnitRecord = $this->postJson('/api/schedule/appointments', $this->payload($owner, $ownerStaffId));

        // Assert
        $withoutRecord->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $otherUnitRecord->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $this->assertSame(0, $this->bookingCount());
    }

    public function test_never_uses_staff_or_service_of_another_tenant(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('outra');
        $otherStaffId = $this->ownerStaffId($other);
        $otherServiceId = $this->serviceId($other, 'Corte');
        $this->actingAsOwner($owner);

        // Act
        $otherStaff = $this->postJson('/api/schedule/appointments', $this->payload($owner, $otherStaffId));
        $otherService = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['service_ids' => [$otherServiceId]]));

        // Assert
        $otherStaff->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $otherService->assertNotFound()->assertJsonPath('code', 'SERVICE_NOT_FOUND');
        $this->assertSame(0, $this->bookingCount());
        $this->assertSame(0, Client::query()->count());
    }

    public function test_multiple_services_add_up(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $cut = $this->serviceId($owner, 'Corte');
        $beard = $this->serviceId($owner, 'Barba');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['service_ids' => [$cut, $beard]]));

        // Assert
        $response->assertCreated()
            ->assertJsonPath('duration_minutes', 75)
            ->assertJsonPath('ends_at', '11:15')
            ->assertJsonPath('price_in_cents', 9000)
            ->assertJsonPath('service_name', 'Corte + Barba')
            ->assertJsonPath('service_id', $cut)
            ->assertJsonPath('service_ids', [$cut, $beard]);
    }

    public function test_second_request_for_the_same_slot_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $first = $this->postJson('/api/schedule/appointments', $this->payload($owner));

        // Act
        $second = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['client_name' => 'Outra Pessoa']));

        // Assert
        $first->assertCreated();
        $second->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame(1, $this->bookingCount());
        $this->assertSame(1, Client::query()->where('email', 'maria@example.com')->count());
    }

    public function test_loaned_staff_is_not_bookable_after_the_loan_ends(): void
    {
        // Arrange: the main unit lends a barber to the branch until Wednesday 21/10.
        $owner = $this->barbershop();
        $branchId = $this->branchOf($owner);
        [, $origin] = $this->teamBarber($owner);
        $moveResponse = $this->move($origin->id, $branchId, ['kind' => 'loan', 'ends_on' => '2026-10-21'])->assertCreated();
        $loanedStaffId = (int) $moveResponse->json('to_staff_id');
        $serviceId = $this->servicesOf($branchId)[0];
        $headers = ['X-Unit' => (string) $branchId];
        $body = ['staff_id' => $loanedStaffId, 'service_ids' => [$serviceId], 'time' => '10:00', 'client_name' => 'Maria Lima', 'client_whatsapp' => '11912345678'];

        // Act
        $lastDay = $this->postJson('/api/schedule/appointments', [...$body, 'date' => '2026-10-21'], $headers);
        $after = $this->postJson('/api/schedule/appointments', [...$body, 'date' => '2026-10-22'], $headers);

        // Assert
        $lastDay->assertCreated();
        $after->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertSame(1, $this->bookingCount());
    }

    /** @return array<string, array{0: string, 1: string}> method, url */
    public static function newRoutes(): array
    {
        return [
            'free times' => ['getJson', '/api/schedule/free-times?staff_id=1&date=2026-10-21&service_ids[]=1'],
            'create' => ['postJson', '/api/schedule/appointments'],
            'create series' => ['postJson', '/api/schedule/appointments/series'],
        ];
    }

    #[DataProvider('newRoutes')]
    public function test_routes_require_authentication(string $method, string $url): void
    {
        // Arrange
        $this->app['auth']->forgetGuards();

        // Act
        $response = $this->{$method}($url);

        // Assert
        $response->assertUnauthorized();
    }

    public function test_created_booking_blocks_the_public_availability(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        $serviceId = $this->serviceId($owner, 'Corte');
        $url = "/api/public/rafael/availability?service_ids[]={$serviceId}&staff_id={$staffId}";
        $before = collect($this->getJson($url)->json('days'))->keyBy('date')['2026-10-21']['times'];
        $this->actingAsOwner($owner);

        // Act
        $this->postJson('/api/schedule/appointments', $this->payload($owner))->assertCreated();
        $after = collect($this->getJson($url)->json('days'))->keyBy('date')['2026-10-21']['times'];

        // Assert
        $this->assertContains('10:00', $before);
        $this->assertNotContains('10:00', $after);
        $this->assertNotContains('10:30', $after);
    }

    public function test_new_email_creates_a_global_client_without_password(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['client_email' => 'Maria@Example.com']));

        // Assert
        $response->assertCreated();
        $client = Client::query()->where('email', 'maria@example.com')->sole();
        $this->assertNull($client->password);
        $row = BookingRequest::withoutGlobalScopes()->sole();
        $this->assertSame($client->id, $row->client_id);
        $this->assertSame('maria@example.com', $row->client_email);
        $this->assertSame('Maria Lima', $row->client_name);
        $this->assertSame('11912345678', $row->client_whatsapp);
    }

    public function test_existing_global_client_is_linked_not_changed(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $client = Client::factory()->create(['email' => 'maria@example.com', 'name' => 'Nome Original', 'phone' => '21999990000']);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner));

        // Assert
        $response->assertCreated()->assertJsonPath('client_id', $client->id)->assertJsonPath('client_name', 'Maria Lima');
        $fresh = $client->fresh();
        $this->assertSame('Nome Original', $fresh->name);
        $this->assertSame('21999990000', $fresh->phone);
        $this->assertSame('Maria Lima', BookingRequest::withoutGlobalScopes()->sole()->client_name);
        $this->assertStringNotContainsString('Nome Original', (string) $response->getContent());
        $this->assertStringNotContainsString('21999990000', (string) $response->getContent());
        $this->assertSame(1, Client::query()->count());
    }

    public function test_client_without_email_is_allowed_and_gets_no_email(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['client_email' => null]));

        // Assert
        $response->assertCreated()->assertJsonPath('client_id', null)->assertJsonPath('client_email', '');
        Notification::assertNothingSent();
        $this->assertSame(0, Client::query()->count());
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidClients(): array
    {
        return [
            'short name' => [['client_name' => 'A'], 'client_name'],
            'missing name' => [['client_name' => ''], 'client_name'],
            'invalid whatsapp' => [['client_whatsapp' => '123'], 'client_whatsapp'],
            'invalid email' => [['client_email' => 'not-an-email'], 'client_email'],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidClients')]
    public function test_validates_client_fields(array $overrides, string $field): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: $overrides));

        // Assert
        $response->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame(0, $this->bookingCount());
    }

    public function test_owner_author_is_not_notified_but_the_barber_is(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->workingBarber($owner);
        $this->actingAsOwner($owner);

        // Act
        $this->postJson('/api/schedule/appointments', $this->payload($owner, $staffId))->assertCreated();

        // Assert
        Queue::assertPushed(SendPushToUsers::class, fn (SendPushToUsers $job): bool => $job->data->user_ids === [$barber->id]);
        Queue::assertPushed(SendPushToUsers::class, 1);
    }

    public function test_barber_author_is_not_notified_but_the_owner_is(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->workingBarber($owner);
        Passport::actingAs($barber);

        // Act
        $this->postJson('/api/schedule/appointments', $this->payload($owner, $staffId))->assertCreated();

        // Assert
        Queue::assertPushed(SendPushToUsers::class, fn (SendPushToUsers $job): bool => $job->data->user_ids === [$owner->id]);
        Queue::assertPushed(SendPushToUsers::class, 1);
    }

    public function test_no_push_when_the_only_recipient_is_the_author(): void
    {
        // Arrange (the owner's own staff row: staff user and organization owner are the same person)
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner));

        // Assert
        $response->assertCreated();
        Queue::assertNotPushed(SendPushToUsers::class);
    }

    public function test_push_targets_only_the_computed_users(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->workingBarber($owner);
        $this->actingAsOwner($owner);

        // Act
        $this->postJson('/api/schedule/appointments', $this->payload($owner, $staffId))->assertCreated();

        // Assert
        Queue::assertPushed(SendPushToUsers::class, function (SendPushToUsers $job) use ($barber, $owner): bool {
            $message = $job->data->message;

            return $job->data->tenant_id === $owner->tenant_id
                && $job->data->user_ids === [$barber->id]
                && str_contains($message->body, 'Maria Lima')
                && str_contains($message->body, 'Corte')
                && str_contains($message->body, '21/10')
                && str_contains($message->body, '10:00')
                && $message->url === '/painel';
        });
        Queue::assertNotPushed(SendPushToTenant::class);
    }

    public function test_single_booking_sends_the_accepted_email_when_the_client_has_one(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $this->postJson('/api/schedule/appointments', $this->payload($owner))->assertCreated();

        // Assert
        Notification::assertSentOnDemand(BookingEmailNotification::class, fn (BookingEmailNotification $notification): bool => $notification->data->kind === BookingEmailKind::Accepted
            && $notification->data->client_email === 'maria@example.com'
            && $notification->data->date === '2026-10-21'
            && $notification->data->time === '10:00');
        Notification::assertCount(1);
    }

    public function test_opted_out_client_gets_no_email(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $client = Client::factory()->create(['email' => 'maria@example.com', 'emails_opted_out_at' => now()]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson('/api/schedule/appointments', $this->payload($owner));

        // Assert
        $response->assertCreated()->assertJsonPath('client_id', $client->id)->assertJsonPath('status', 'confirmed');
        Notification::assertNothingSent();
        Queue::assertNotPushed(SendPushToClient::class);
    }

    public function test_created_booking_is_reminded(): void
    {
        // Arrange: now is Monday 10:00, so the reminder window is Tuesday 06:00 to 14:00.
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $this->postJson('/api/schedule/appointments', $this->payload($owner, overrides: ['date' => '2026-10-20']))->assertCreated();

        // Act
        $due = app(ListRemindableBookings::class)->handle(new ReminderWindowData(
            tenant_ids: [$owner->tenant_id],
            from: '2026-10-20 06:00',
            to: '2026-10-20 14:00',
        ));

        // Assert
        $this->assertCount(1, $due->all());
        $this->assertSame('maria@example.com', $due->all()[0]->booking->client_email);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Tests\Feature;

use Domain\Client\Models\Client;
use Domain\Identity\Models\User;
use Domain\Notification\Jobs\SendPushToUsers;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Models\BookingSeries;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\BookingSettings;
use Domain\Settings\Support\PublicSettingsCache;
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
use RuntimeException;
use Tests\TestCase;

/**
 * 2026-10-19 is a Monday; "now" is 10:00 that day. Owner hours: Mon-Fri 09-19, Sat 09-14, Sun closed.
 * The default series starts on Wednesday 2026-10-21 at 10:00 (Corte, 45 min).
 */
final class CreateAppointmentSeriesTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

    private const URL = '/api/schedule/appointments/series';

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
            'periodicity' => 'weekly',
            'occurrences' => 3,
            ...$overrides,
        ];
    }

    /** @return array{0: User, 1: int} a barber of the unit with the unit's hours and services */
    private function workingBarber(User $owner): array
    {
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->inTenant($owner, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $staffId));

        return [$barber, $staffId];
    }

    private function inTenant(User $owner, callable $callback): mixed
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, $callback);
    }

    private function bookingCount(): int
    {
        return BookingRequest::withoutGlobalScopes()->count();
    }

    private function seriesCount(): int
    {
        return BookingSeries::withoutGlobalScopes()->count();
    }

    public function test_weekly_series_creates_every_occurrence(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $payload = $this->payload($owner, overrides: ['occurrences' => 4]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $payload);

        // Assert
        $response->assertCreated()->assertJsonCount(4, 'created')->assertJsonCount(0, 'skipped');
        $seriesId = $response->json('series_id');
        $this->assertSame(['2026-10-21', '2026-10-28', '2026-11-04', '2026-11-11'], array_column($response->json('created'), 'date'));
        $rows = BookingRequest::withoutGlobalScopes()->orderBy('date')->get();
        $this->assertCount(4, $rows);
        foreach ($rows as $row) {
            $this->assertSame($seriesId, $row->series_id);
            $this->assertSame(BookingStatus::Confirmed, $row->status);
            $this->assertSame($payload['staff_id'], $row->staff_id);
            $this->assertSame($payload['service_ids'], $row->service_ids);
            $this->assertSame('10:00', $row->starts_at);
            $this->assertSame('10:45', $row->ends_at);
            $this->assertSame($owner->id, $row->created_by_user_id);
            $this->assertFalse($row->is_fit_in);
        }
        $series = BookingSeries::withoutGlobalScopes()->sole();
        $this->assertSame($seriesId, $series->id);
        $this->assertSame($owner->tenant_id, $series->tenant_id);
        $this->assertSame('weekly', $series->periodicity);
        $this->assertSame(4, $series->occurrences);
        $this->assertSame(Client::query()->where('email', 'maria@example.com')->value('id'), $series->client_id);
    }

    public function test_biweekly_series(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $this->payload($owner, overrides: ['periodicity' => 'biweekly']));

        // Assert
        $response->assertCreated();
        $this->assertSame(['2026-10-21', '2026-11-04', '2026-11-18'], array_column($response->json('created'), 'date'));
        $this->assertSame('biweekly', BookingSeries::withoutGlobalScopes()->sole()->periodicity);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidSeries(): array
    {
        return [
            'one occurrence' => [['occurrences' => 1], 'occurrences'],
            'thirteen occurrences' => [['occurrences' => 13], 'occurrences'],
            'missing occurrences' => [['occurrences' => null], 'occurrences'],
            'monthly' => [['periodicity' => 'monthly'], 'periodicity'],
            'missing periodicity' => [['periodicity' => null], 'periodicity'],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidSeries')]
    public function test_validates_occurrences_and_periodicity(array $overrides, string $field): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $this->payload($owner, overrides: $overrides));

        // Assert
        $response->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame(0, $this->bookingCount());
        $this->assertSame(0, $this->seriesCount());
        $this->assertSame(0, Client::query()->count());
    }

    /** @return array<string, array{0: string, 1: string}> reason, code of the skipped 2026-10-28 */
    public static function conflictingOccurrences(): array
    {
        return [
            'clash' => ['clash', 'SLOT_UNAVAILABLE'],
            'block' => ['block', 'SLOT_UNAVAILABLE'],
            'vacation' => ['vacation', 'SLOT_UNAVAILABLE'],
            'day closed by an hours override' => ['override', 'SLOT_UNAVAILABLE'],
            'loan ended' => ['loan', 'STAFF_NOT_BOOKABLE'],
        ];
    }

    #[DataProvider('conflictingOccurrences')]
    public function test_conflicting_occurrences_are_skipped_and_reported(string $reason, string $code): void
    {
        // Arrange (the series is 21/10, 28/10 and 04/11; the reason hits only 28/10, or 04/11 for the loan)
        $owner = $this->barbershop();
        $payload = $this->payload($owner);
        $headers = [];
        $skippedDate = '2026-10-28';
        if ($reason === 'clash') {
            $this->bookingRequest($owner, '2026-10-28', '10:30', BookingStatus::Confirmed);
        }
        if ($reason === 'block') {
            $staffId = $payload['staff_id'];
            $this->inTenant($owner, fn () => StaffTimeBlock::query()->create(['staff_id' => $staffId, 'starts_at' => '2026-10-28 09:00', 'ends_at' => '2026-10-28 12:00']));
        }
        if ($reason === 'override') {
            $staffId = $payload['staff_id'];
            $this->inTenant($owner, fn () => StaffHourOverride::query()->create(['staff_id' => $staffId, 'starts_on' => '2026-10-28', 'ends_on' => '2026-10-28', 'is_open' => false]));
        }
        if ($reason === 'vacation') {
            $this->inTenant($owner, function (): void {
                BookingSettings::query()->update(['vacation_enabled' => true, 'vacation_starts_on' => '2026-10-27', 'vacation_ends_on' => '2026-10-29']);
                app(PublicSettingsCache::class)->forget();
            });
        }
        if ($reason === 'loan') {
            // The main unit lends a barber to the branch until Wednesday 28/10.
            $branchId = $this->branchOf($owner);
            [, $origin] = $this->teamBarber($owner);
            $loanedStaffId = (int) $this->move($origin->id, $branchId, ['kind' => 'loan', 'ends_on' => '2026-10-28'])->assertCreated()->json('to_staff_id');
            $payload = [...$payload, 'staff_id' => $loanedStaffId, 'service_ids' => [$this->servicesOf($branchId)[0]]];
            $headers = ['X-Unit' => (string) $branchId];
            $skippedDate = '2026-11-04';
        }
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $payload, $headers);

        // Assert
        $response->assertCreated()
            ->assertJsonCount(2, 'created')
            ->assertJsonPath('skipped', [['date' => $skippedDate, 'code' => $code]]);
        $this->assertNotContains($skippedDate, array_column($response->json('created'), 'date'));
        $this->assertSame(2, BookingRequest::withoutGlobalScopes()->where('series_id', $response->json('series_id'))->count());
    }

    /** @return array<string, array{0: string}> */
    public static function everythingFails(): array
    {
        return [
            'every day taken' => ['clash'],
            'closed weekday' => ['closed'],
        ];
    }

    #[DataProvider('everythingFails')]
    public function test_series_where_everything_fails_creates_nothing(string $reason): void
    {
        // Arrange (a weekly series shares its weekday, so a closed day closes every occurrence)
        $owner = $this->barbershop();
        $staffId = $this->ownerStaffId($owner);
        if ($reason === 'clash') {
            foreach (['2026-10-21', '2026-10-28', '2026-11-04'] as $date) {
                $this->bookingRequest($owner, $date, '10:00', BookingStatus::Pending);
            }
        }
        if ($reason === 'closed') {
            $this->inTenant($owner, fn () => StaffBusinessHour::query()->where('staff_id', $staffId)->where('weekday', 3)->update(['is_open' => false]));
        }
        $before = $this->bookingCount();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $this->payload($owner));

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'SLOT_UNAVAILABLE');
        $this->assertSame($before, $this->bookingCount());
        $this->assertSame(0, $this->seriesCount());
        $this->assertSame(0, Client::query()->count());
        Queue::assertNotPushed(SendPushToUsers::class);
    }

    public function test_series_goes_beyond_the_public_window(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->inTenant($owner, function (): void {
            BookingSettings::query()->update(['booking_window_days' => 7]);
            app(PublicSettingsCache::class)->forget();
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $this->payload($owner, overrides: ['occurrences' => 12]));

        // Assert
        $response->assertCreated()->assertJsonCount(12, 'created')->assertJsonCount(0, 'skipped');
        $this->assertSame('2027-01-06', $response->json('created.11.date'));
    }

    public function test_barber_series_only_on_own_agenda(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->workingBarber($owner);
        [, $colleagueStaffId] = $this->workingBarber($owner);
        Passport::actingAs($barber);

        // Act
        $own = $this->postJson(self::URL, $this->payload($owner, $staffId));
        $forColleague = $this->postJson(self::URL, $this->payload($owner, $colleagueStaffId, ['time' => '15:00']));

        // Assert
        $own->assertCreated()->assertJsonCount(3, 'created');
        $forColleague->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $this->assertSame(0, BookingRequest::withoutGlobalScopes()->where('staff_id', $colleagueStaffId)->count());
        $this->assertSame(1, $this->seriesCount());
        $this->assertSame([$barber->id], BookingRequest::withoutGlobalScopes()->distinct()->pluck('created_by_user_id')->all());
    }

    public function test_series_sends_one_summary_push_and_no_emails(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->workingBarber($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $this->payload($owner, $staffId, ['occurrences' => 4]));

        // Assert
        $response->assertCreated();
        Queue::assertPushed(SendPushToUsers::class, 1);
        Queue::assertPushed(SendPushToUsers::class, function (SendPushToUsers $job) use ($barber, $owner, $response): bool {
            $message = $job->data->message;

            return $job->data->tenant_id === $owner->tenant_id
                && $job->data->user_ids === [$barber->id]
                && str_contains($message->body, 'Maria Lima')
                && str_contains($message->body, '4 horários')
                && str_contains($message->body, '21/10')
                && str_contains($message->body, '10:00')
                && $message->url === '/painel'
                && $message->tag === 'panel-series-'.$response->json('series_id');
        });
        Notification::assertNothingSent();
    }

    public function test_series_occurrence_behaves_like_a_normal_booking(): void
    {
        // Arrange (a weekly series from today: 19/10, 26/10 and 02/11)
        $owner = $this->barbershop();
        [, $barberStaffId] = $this->workingBarber($owner);
        $client = Client::factory()->registered()->create(['email' => 'maria@example.com']);
        $this->actingAsOwner($owner);
        $created = $this->postJson(self::URL, $this->payload($owner, overrides: ['date' => '2026-10-19', 'time' => '09:30']))
            ->assertCreated()->json('created');
        [$today, $nextWeek, $inTwoWeeks] = array_column($created, 'id');

        // Act
        $completed = $this->postJson("/api/schedule/requests/{$today}/complete");
        $reassigned = $this->postJson("/api/schedule/requests/{$inTwoWeeks}/reassign", ['staff_id' => $barberStaffId]);
        $this->app['auth']->forgetGuards();
        Passport::actingAs($client, [], 'client');
        $cancelled = $this->postJson("/api/client/appointments/{$nextWeek}/cancel");

        // Assert
        $completed->assertCreated();
        $reassigned->assertCreated()->assertJsonPath('staff_id', $barberStaffId);
        $cancelled->assertNoContent();
        $rows = BookingRequest::withoutGlobalScopes()->get()->keyBy('id');
        $this->assertSame(BookingStatus::Completed, $rows[$today]->status);
        $this->assertSame(BookingStatus::Cancelled, $rows[$nextWeek]->status);
        $this->assertSame($barberStaffId, $rows[$inTwoWeeks]->staff_id);
        $this->assertSame(BookingStatus::Confirmed, $rows[$inTwoWeeks]->status);
        $this->assertCount(1, $rows->pluck('series_id')->unique());
    }

    public function test_series_is_atomic(): void
    {
        // Arrange: the 3rd insert of a booking fails.
        $owner = $this->barbershop();
        $inserts = 0;
        BookingRequest::creating(function () use (&$inserts): void {
            if (++$inserts === 3) {
                throw new RuntimeException('forced failure');
            }
        });
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $this->payload($owner, overrides: ['occurrences' => 4]));

        // Assert
        $response->assertServerError();
        $this->assertSame(3, $inserts);
        $this->assertSame(0, $this->bookingCount());
        $this->assertSame(0, $this->seriesCount());
        $this->assertSame(0, Client::query()->count());
        Queue::assertNotPushed(SendPushToUsers::class);
    }

    public function test_fit_in_series_is_refused(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson(self::URL, $this->payload($owner, overrides: ['fit_in' => true]));

        // Assert
        $response->assertUnprocessable()->assertJsonValidationErrors('fit_in');
        $this->assertSame(0, $this->bookingCount());
        $this->assertSame(0, $this->seriesCount());
    }

    public function test_requires_authentication(): void
    {
        // Arrange
        $this->app['auth']->forgetGuards();

        // Act
        $response = $this->postJson(self::URL);

        // Assert
        $response->assertUnauthorized();
    }

    public function test_series_never_uses_staff_or_service_of_another_tenant(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('outra');
        $otherStaffId = $this->ownerStaffId($other);
        $otherServiceId = $this->serviceId($other, 'Corte');
        $this->actingAsOwner($owner);

        // Act
        $otherStaff = $this->postJson(self::URL, $this->payload($owner, $otherStaffId));
        $otherService = $this->postJson(self::URL, $this->payload($owner, overrides: ['service_ids' => [$otherServiceId]]));

        // Assert
        $otherStaff->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $otherService->assertNotFound()->assertJsonPath('code', 'SERVICE_NOT_FOUND');
        $this->assertSame(0, $this->bookingCount());
        $this->assertSame(0, $this->seriesCount());
        $this->assertSame(0, Client::query()->count());
    }
}

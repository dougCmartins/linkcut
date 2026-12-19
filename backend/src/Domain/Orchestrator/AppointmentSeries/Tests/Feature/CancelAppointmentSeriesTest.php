<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Tests\Feature;

use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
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
 * The default series is weekly from today at 09:30 (Corte, 45 min): 19/10, 26/10, 02/11, 09/11, 16/11.
 */
final class CancelAppointmentSeriesTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const CREATE_URL = '/api/schedule/appointments/series';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
        Queue::fake();
    }

    private static function url(int $seriesId): string
    {
        return "/api/schedule/series/{$seriesId}/cancel";
    }

    /**
     * Creates the series through the API, signed in as $author.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{0: int, 1: array<string, int>} the series id and the booking id by date
     */
    private function series(User $owner, User $author, ?int $staffId = null, array $overrides = []): array
    {
        $this->signIn($author);
        $response = $this->postJson(self::CREATE_URL, [
            'staff_id' => $staffId ?? $this->ownerStaffId($owner),
            'service_ids' => [$this->serviceId($owner, 'Corte')],
            'date' => '2026-10-19',
            'time' => '09:30',
            'client_name' => 'Maria Lima',
            'client_whatsapp' => '(11) 91234-5678',
            'periodicity' => 'weekly',
            'occurrences' => 5,
            ...$overrides,
        ])->assertCreated();

        return [
            (int) $response->json('series_id'),
            array_column($response->json('created'), 'id', 'date'),
        ];
    }

    private function signIn(User $user): void
    {
        $this->app['auth']->forgetGuards();
        Passport::actingAs($user);
    }

    /** @return array{0: User, 1: int} a barber of the unit with the unit's hours and services */
    private function workingBarber(User $owner): array
    {
        [$barber, $staffId] = $this->barberStaff($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $staffId));

        return [$barber, $staffId];
    }

    /** @param array<string, mixed> $attributes */
    private function changeBooking(int $id, array $attributes): void
    {
        BookingRequest::withoutGlobalScopes()->whereKey($id)->update($attributes);
    }

    /** @return array<string, string> status by date */
    private function statusesBySeries(int $seriesId): array
    {
        return BookingRequest::withoutGlobalScopes()
            ->where('series_id', $seriesId)
            ->orderBy('date')
            ->get()
            ->mapWithKeys(fn (BookingRequest $row): array => [$row->date => $row->status->value])
            ->all();
    }

    public function test_cancels_the_pending_and_confirmed_from_today(): void
    {
        // Arrange: a past confirmed one, today completed, then pending, confirmed, already cancelled, confirmed.
        $owner = $this->barbershop();
        [$seriesId, $ids] = $this->series($owner, $owner);
        $past = $this->bookingRequest($owner, '2026-10-12', '09:30', BookingStatus::Confirmed, attributes: ['series_id' => $seriesId]);
        $this->changeBooking($ids['2026-10-19'], ['status' => BookingStatus::Completed->value]);
        $this->changeBooking($ids['2026-10-26'], ['status' => BookingStatus::Pending->value]);
        $this->changeBooking($ids['2026-11-09'], ['status' => BookingStatus::Cancelled->value]);

        // Act
        $response = $this->postJson(self::url($seriesId));

        // Assert
        $response->assertOk()->assertExactJson(['cancelled' => 3, 'kept' => 2]);
        $this->assertSame([
            '2026-10-12' => 'confirmed',
            '2026-10-19' => 'completed',
            '2026-10-26' => 'cancelled',
            '2026-11-02' => 'cancelled',
            '2026-11-09' => 'cancelled',
            '2026-11-16' => 'cancelled',
        ], $this->statusesBySeries($seriesId));
        $this->assertSame(BookingStatus::Confirmed, $past->fresh()->status);
    }

    public function test_partial_cancel_by_date_range(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$seriesId] = $this->series($owner, $owner);

        // Act
        $response = $this->postJson(self::url($seriesId), ['from_date' => '2026-10-26', 'to_date' => '2026-11-02']);

        // Assert
        $response->assertOk()->assertExactJson(['cancelled' => 2, 'kept' => 3]);
        $this->assertSame([
            '2026-10-19' => 'confirmed',
            '2026-10-26' => 'cancelled',
            '2026-11-02' => 'cancelled',
            '2026-11-09' => 'confirmed',
            '2026-11-16' => 'confirmed',
        ], $this->statusesBySeries($seriesId));
    }

    /** @return array<string, array{0: array<string, string>, 1: string}> */
    public static function invalidRanges(): array
    {
        return [
            'to before from' => [['from_date' => '2026-11-02', 'to_date' => '2026-10-26'], 'to_date'],
            'invalid from' => [['from_date' => '2026-13-01'], 'from_date'],
            'invalid to' => [['from_date' => '2026-10-26', 'to_date' => '02/11/2026'], 'to_date'],
            // Contract kept on purpose: `to_date` alone is 422 (it needs `from_date`), see CancelSeriesData.
            'to without from' => [['to_date' => '2026-11-02'], 'from_date'],
        ];
    }

    /** @param array<string, string> $body */
    #[DataProvider('invalidRanges')]
    public function test_validates_the_range(array $body, string $field): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$seriesId] = $this->series($owner, $owner);

        // Act
        $response = $this->postJson(self::url($seriesId), $body);

        // Assert
        $response->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame(['confirmed'], array_values(array_unique($this->statusesBySeries($seriesId))));
    }

    public function test_past_range_is_allowed(): void
    {
        // Arrange: two occurrences moved to past days, one pending and one confirmed.
        $owner = $this->barbershop();
        [$seriesId, $ids] = $this->series($owner, $owner);
        $this->changeBooking($ids['2026-10-19'], ['date' => '2026-10-05', 'status' => BookingStatus::Pending->value]);
        $this->changeBooking($ids['2026-10-26'], ['date' => '2026-10-12']);

        // Act
        $response = $this->postJson(self::url($seriesId), ['from_date' => '2026-10-01', 'to_date' => '2026-10-12']);

        // Assert
        $response->assertOk()->assertExactJson(['cancelled' => 2, 'kept' => 3]);
        $statuses = $this->statusesBySeries($seriesId);
        $this->assertSame('cancelled', $statuses['2026-10-05']);
        $this->assertSame('cancelled', $statuses['2026-10-12']);
        $this->assertSame('confirmed', $statuses['2026-11-02']);
    }

    public function test_barber_cancels_only_own_series(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->workingBarber($owner);
        [, $colleagueStaffId] = $this->workingBarber($owner);
        [$ownSeries] = $this->series($owner, $barber, $barberStaffId);
        [$colleagueSeries] = $this->series($owner, $owner, $colleagueStaffId);
        [$otherOwnSeries] = $this->series($owner, $barber, $barberStaffId, ['time' => '11:00']);
        $this->signIn($barber);

        // Act
        $own = $this->postJson(self::url($ownSeries));
        $ofColleague = $this->postJson(self::url($colleagueSeries));
        $this->signIn($owner);
        $byOwner = $this->postJson(self::url($otherOwnSeries));

        // Assert
        $own->assertOk()->assertJsonPath('cancelled', 5);
        $ofColleague->assertForbidden()->assertJsonPath('code', 'BOOKING_FORBIDDEN');
        $byOwner->assertOk()->assertJsonPath('cancelled', 5);
        $this->assertSame(['confirmed'], array_values(array_unique($this->statusesBySeries($colleagueSeries))));
    }

    public function test_barber_keeps_occurrences_reassigned_to_a_colleague(): void
    {
        // Arrange: the barber's series, with one occurrence now on a colleague's agenda.
        $owner = $this->barbershop();
        [$barber, $barberStaffId] = $this->workingBarber($owner);
        [, $colleagueStaffId] = $this->workingBarber($owner);
        [$seriesId, $ids] = $this->series($owner, $barber, $barberStaffId);
        $this->changeBooking($ids['2026-11-02'], ['staff_id' => $colleagueStaffId]);
        $this->signIn($barber);

        // Act
        $response = $this->postJson(self::url($seriesId));

        // Assert
        $response->assertOk()->assertExactJson(['cancelled' => 4, 'kept' => 1]);
        $this->assertSame([
            '2026-10-19' => 'cancelled',
            '2026-10-26' => 'cancelled',
            '2026-11-02' => 'confirmed',
            '2026-11-09' => 'cancelled',
            '2026-11-16' => 'cancelled',
        ], $this->statusesBySeries($seriesId));
    }

    public function test_owner_cancels_occurrences_reassigned_to_a_colleague(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $barberStaffId] = $this->workingBarber($owner);
        [, $colleagueStaffId] = $this->workingBarber($owner);
        [$seriesId, $ids] = $this->series($owner, $owner, $barberStaffId);
        $this->changeBooking($ids['2026-11-02'], ['staff_id' => $colleagueStaffId]);

        // Act
        $response = $this->postJson(self::url($seriesId));

        // Assert
        $response->assertOk()->assertExactJson(['cancelled' => 5, 'kept' => 0]);
        $this->assertSame(['cancelled'], array_values(array_unique($this->statusesBySeries($seriesId))));
    }

    public function test_series_of_another_tenant_is_not_found(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('outra');
        [$otherSeries] = $this->series($other, $other);
        $this->signIn($owner);

        // Act
        $ofOtherTenant = $this->postJson(self::url($otherSeries));
        $missing = $this->postJson(self::url($otherSeries + 1000));

        // Assert
        $ofOtherTenant->assertNotFound()->assertJsonPath('code', 'SERIES_NOT_FOUND');
        $missing->assertNotFound()->assertJsonPath('code', 'SERIES_NOT_FOUND');
        $this->assertSame(['confirmed'], array_values(array_unique($this->statusesBySeries($otherSeries))));
    }

    public function test_cancel_sends_no_email_and_frees_the_times(): void
    {
        // Arrange: a series with a client e-mail, inside the public window.
        $owner = $this->barbershop();
        [$seriesId] = $this->series($owner, $owner, overrides: ['client_email' => 'maria@example.com', 'date' => '2026-10-21', 'time' => '10:00']);
        $availability = '/api/public/rafael/availability?service_ids[]='.$this->serviceId($owner, 'Corte');
        $before = $this->getJson($availability)->assertOk()->json('days');
        Notification::fake();

        // Act
        $this->postJson(self::url($seriesId))->assertOk()->assertJsonPath('cancelled', 5);

        // Assert
        Notification::assertNothingSent();
        $after = collect($this->getJson($availability)->assertOk()->json('days'))->keyBy('date');
        $timesBefore = collect($before)->keyBy('date');
        $this->assertNotContains('10:00', $timesBefore['2026-10-21']['times']);
        $this->assertContains('10:00', $after['2026-10-21']['times']);
    }

    public function test_cancel_is_idempotent(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$seriesId] = $this->series($owner, $owner);
        $this->postJson(self::url($seriesId))->assertOk()->assertJsonPath('cancelled', 5);

        // Act
        $response = $this->postJson(self::url($seriesId));

        // Assert
        $response->assertOk()->assertExactJson(['cancelled' => 0, 'kept' => 0]);
    }

    public function test_completed_occurrences_and_revenue_are_untouched(): void
    {
        // Arrange: today's occurrence is completed (revenue and commission written).
        $owner = $this->barbershop();
        [$seriesId, $ids] = $this->series($owner, $owner);
        $this->postJson("/api/schedule/requests/{$ids['2026-10-19']}/complete")->assertCreated();
        $revenueBefore = RevenueEntry::withoutGlobalScopes()->orderBy('id')->get()->toArray();
        $commissionBefore = CommissionEntry::withoutGlobalScopes()->orderBy('id')->get()->toArray();

        // Act
        $response = $this->postJson(self::url($seriesId));

        // Assert
        $response->assertOk()->assertExactJson(['cancelled' => 4, 'kept' => 1]);
        $this->assertSame('completed', $this->statusesBySeries($seriesId)['2026-10-19']);
        $this->assertNotEmpty($revenueBefore);
        $this->assertSame($ids['2026-10-19'], $revenueBefore[0]['booking_request_id']);
        $this->assertSame($revenueBefore, RevenueEntry::withoutGlobalScopes()->orderBy('id')->get()->toArray());
        $this->assertSame($commissionBefore, CommissionEntry::withoutGlobalScopes()->orderBy('id')->get()->toArray());
    }

    public function test_requires_authentication(): void
    {
        // Arrange
        $this->app['auth']->forgetGuards();

        // Act
        $response = $this->postJson(self::url(1));

        // Assert
        $response->assertUnauthorized();
    }
}

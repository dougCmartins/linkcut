<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffMove\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\Staff;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The origin offers a lent barber again the day after the last day of the loan (docs/decisoes/0009 P1). Today is Monday 19/10/2026. */
final class LoanReturnAvailabilityTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use StaffMoveFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
        Notification::fake();
    }

    /**
     * The only barber of the main unit is the one to lend (the owner's row is switched off, so the "any barber" cases
     * are about him alone); returns [owner, origin row, branch id, move id].
     */
    private function lend(string $kind = 'loan', ?string $endsOn = '2026-10-21'): array
    {
        $owner = $this->barbershop('rafael');
        $branchId = $this->branchOf($owner);
        [, $staff] = $this->teamBarber($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner, $staff): void {
            Staff::query()->whereKeyNot($staff->id)->update(['active' => false]);
            SeedStaffSchedule::forStaff($owner->tenant_id, $staff->id);
        });
        $overrides = $kind === 'loan' ? ['kind' => 'loan', 'ends_on' => $endsOn] : [];
        $moveId = (int) $this->move($staff->id, $branchId, $overrides)->assertCreated()->json('id');
        $this->app['auth']->forgetGuards();

        return [$owner, $staff, $branchId, $moveId];
    }

    /** @return array<string, list<string>> date => times */
    private function days(TestResponse $response): array
    {
        return collect($response->assertOk()->json('days'))->mapWithKeys(fn (array $day): array => [$day['date'] => $day['times']])->all();
    }

    private function book(string $slug, int $cutId, string $date, ?int $staffId = null): TestResponse
    {
        return $this->postJson("/api/public/{$slug}/booking-requests", [
            'client_name' => 'João Silva', 'client_whatsapp' => '(11) 91234-5678', 'client_email' => 'joao@example.com',
            'service_ids' => [$cutId], 'staff_id' => $staffId, 'date' => $date, 'time' => '10:00',
        ]);
    }

    public function test_the_origin_offers_the_lent_barber_only_after_the_last_day_of_the_loan(): void
    {
        // Arrange
        [$owner, $staff] = $this->lend();
        $cutId = $this->serviceId($owner, 'Corte');

        // Act
        $days = $this->days($this->getJson("/api/public/rafael/availability?service_ids[]={$cutId}&staff_id={$staff->id}"));

        // Assert
        $this->assertSame([], $days['2026-10-20']);
        $this->assertSame([], $days['2026-10-21']);
        $this->assertContains('10:00', $days['2026-10-22']);
    }

    public function test_any_barber_includes_the_lent_one_only_after_the_last_day(): void
    {
        // Arrange
        [$owner] = $this->lend();
        $cutId = $this->serviceId($owner, 'Corte');

        // Act
        $days = $this->days($this->getJson("/api/public/rafael/availability?service_ids[]={$cutId}"));

        // Assert
        $this->assertSame([], $days['2026-10-21']);
        $this->assertContains('10:00', $days['2026-10-22']);
    }

    public function test_a_request_on_the_last_day_is_refused_and_after_it_uses_the_origin_row(): void
    {
        // Arrange
        [$owner, $staff] = $this->lend();
        $cutId = $this->serviceId($owner, 'Corte');

        // Act
        $onLastDay = $this->book('rafael', $cutId, '2026-10-21', $staff->id);
        $recorded = BookingRequest::withoutGlobalScopes()->count();
        $after = $this->book('rafael', $cutId, '2026-10-22', $staff->id);

        // Assert
        $onLastDay->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertSame(0, $recorded);
        $after->assertCreated();
        $this->assertSame($staff->id, (int) BookingRequest::withoutGlobalScopes()->sole()->staff_id);
    }

    public function test_any_barber_request_after_the_loan_picks_the_returning_barber(): void
    {
        // Arrange
        [$owner, $staff] = $this->lend();
        $cutId = $this->serviceId($owner, 'Corte');

        // Act
        $onLastDay = $this->book('rafael', $cutId, '2026-10-21');
        $after = $this->book('rafael', $cutId, '2026-10-22');

        // Assert
        $onLastDay->assertStatus(409);
        $after->assertCreated();
        $this->assertSame($staff->id, (int) BookingRequest::withoutGlobalScopes()->sole()->staff_id);
    }

    public function test_a_barber_of_another_brand_is_never_offered(): void
    {
        // Arrange
        [$owner, $staff] = $this->lend();
        $cutId = $this->serviceId($owner, 'Corte');
        $other = $this->barbershop('outra');
        $otherCut = $this->serviceId($other, 'Corte');
        $this->app['auth']->forgetGuards();
        $before = $this->days($this->getJson("/api/public/outra/availability?service_ids[]={$otherCut}"));

        // Act
        $foreign = $this->days($this->getJson("/api/public/outra/availability?service_ids[]={$otherCut}&staff_id={$staff->id}"));
        $request = $this->book('outra', $otherCut, '2026-10-22', $staff->id);
        $any = $this->days($this->getJson("/api/public/outra/availability?service_ids[]={$otherCut}"));

        // Assert
        $this->assertSame([], array_filter($foreign));
        $request->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertSame($before, $any);
        $this->assertSame(0, BookingRequest::withoutGlobalScopes()->count());
        $this->assertNotSame($cutId, $otherCut);
    }

    public function test_a_transfer_or_an_ended_loan_does_not_offer_the_origin_row(): void
    {
        // Arrange
        [$transferOwner] = $this->lend('transfer');
        $transferCut = $this->serviceId($transferOwner, 'Corte');

        // Act
        $afterTransfer = $this->days($this->getJson("/api/public/rafael/availability?service_ids[]={$transferCut}"));

        // Assert
        $this->assertSame([], array_filter($afterTransfer));
    }

    public function test_a_loan_made_permanent_does_not_offer_the_origin_row(): void
    {
        // Arrange
        [$owner, , , $moveId] = $this->lend();
        $cutId = $this->serviceId($owner, 'Corte');
        $this->actingAsOwner($owner);
        $this->postJson("/api/team/moves/{$moveId}/make-permanent")->assertSuccessful();
        $this->app['auth']->forgetGuards();

        // Act
        $any = $this->days($this->getJson("/api/public/rafael/availability?service_ids[]={$cutId}"));
        $request = $this->book('rafael', $cutId, '2026-10-22');

        // Assert
        $this->assertSame([], array_filter($any));
        $request->assertStatus(409);
        $this->assertSame(0, BookingRequest::withoutGlobalScopes()->count());
    }

    public function test_an_ended_loan_gives_the_origin_row_back_without_the_return_day_rule(): void
    {
        // Arrange
        [$owner, , , $moveId] = $this->lend();
        $cutId = $this->serviceId($owner, 'Corte');
        $this->actingAsOwner($owner);
        $this->postJson("/api/team/moves/{$moveId}/end")->assertSuccessful();
        $this->app['auth']->forgetGuards();

        // Act
        $days = $this->days($this->getJson("/api/public/rafael/availability?service_ids[]={$cutId}"));

        // Assert
        $this->assertContains('10:00', $days['2026-10-21']);
        $this->assertInstanceOf(User::class, $owner);
    }
}

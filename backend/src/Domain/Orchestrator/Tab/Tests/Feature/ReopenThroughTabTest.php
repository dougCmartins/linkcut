<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Finance\Models\CommissionAdjustment;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Actions\ReopenTab;
use Domain\Orchestrator\Tab\Tests\Support\LegacyCompletion;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Service;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReopenThroughTabTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_owner_reopens_and_ledger_rows_go_away(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->completedThroughTab($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => TabPayment::query()->create([
            'tab_id' => Tab::query()->sole()->id, 'method' => PaymentMethod::Pix, 'amount_in_cents' => 5000,
        ]));
        $before = $this->snapshot($owner);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/reopen");
        $reopened = $this->snapshot($owner);
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();
        $completedAgain = $this->snapshot($owner);

        // Assert
        $response->assertSuccessful()->assertJsonPath('status', 'confirmed');
        $this->assertSame(['open', null, null], [$reopened['tabs'][0]['status'], $reopened['tabs'][0]['closed_at'], $reopened['tabs'][0]['closed_by']]);
        $this->assertCount(1, $before['items']);
        $this->assertCount(1, $before['payments']);
        $this->assertSame([$before['items'], $before['payments']], [$reopened['items'], $reopened['payments']]);
        $this->assertSame([[], []], [$reopened['revenue'], $reopened['commission']]);
        $this->assertSame(['confirmed'], $reopened['booking_status']);
        $this->assertSame([$before['tabs'][0]['id']], array_column($completedAgain['tabs'], 'id'));
        $this->assertSame('closed', $completedAgain['tabs'][0]['status']);
        $this->assertSame([1, 1], [count($completedAgain['revenue']), count($completedAgain['commission'])]);
    }

    public function test_completing_again_keeps_price_and_cost_of_the_first_completion_without_a_frozen_price(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $this->rule($owner, 'Corte', 500);
        $booking = $this->completedThroughTab($owner, ['price_in_cents' => null]);
        $first = $this->ledgerValues($owner);
        $this->postJson("/api/schedule/requests/{$booking->id}/reopen")->assertSuccessful();
        $this->changeService($owner, 'Corte', ['price_in_cents' => 8000, 'cost_in_cents' => 900]);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/complete");

        // Assert
        $response->assertSuccessful()->assertJsonPath('price_in_cents', 5000)->assertJsonPath('cost_in_cents', 600);
        $expected = ['price' => 5000, 'cost' => 600, 'base' => 5000, 'percent' => 500, 'commission' => 2500];
        $this->assertSame([$expected, $expected], [$first, $this->ledgerValues($owner)]);
    }

    public function test_completing_again_keeps_the_commission_of_several_services_with_the_cost_adjustment(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $this->rule($owner, 'Corte', 500);
        $this->rule($owner, 'Barba', 300);
        $this->activateServiceCostAdjustment();
        $booking = $this->completedThroughTab($owner, [
            'service_ids' => [$this->serviceId($owner, 'Corte'), $this->serviceId($owner, 'Barba')],
            'service_name' => 'Corte + Barba',
            'price_in_cents' => 8000,
        ]);
        $first = $this->ledgerValues($owner);
        $this->postJson("/api/schedule/requests/{$booking->id}/reopen")->assertSuccessful();
        $this->changeService($owner, 'Corte', ['price_in_cents' => 10000, 'cost_in_cents' => 2000]);
        $this->changeService($owner, 'Barba', ['price_in_cents' => 1000, 'cost_in_cents' => 100]);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/complete");

        // Assert: 8000 - 1000 of cost = 7000; (50% x 5000 + 30% x 4000) / 9000 = 41.1%
        $response->assertSuccessful();
        $expected = ['price' => 8000, 'cost' => 1000, 'base' => 7000, 'percent' => 411, 'commission' => 2877];
        $this->assertSame([$expected, $expected], [$first, $this->ledgerValues($owner)]);
    }

    public function test_reassigned_after_reopening_pays_the_current_barber(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        [, $staffId] = $this->barberStaff($owner);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => SeedStaffSchedule::forStaff($owner->tenant_id, $staffId));
        $this->rule($owner, 'Corte', 500);
        $this->rule($owner, 'Corte', 350, $staffId);
        $booking = $this->completedThroughTab($owner);
        $firstStaffId = $this->snapshot($owner)['commission'][0]['staff_id'];
        $this->postJson("/api/schedule/requests/{$booking->id}/reopen")->assertSuccessful();
        $this->postJson("/api/schedule/requests/{$booking->id}/reassign", ['staff_id' => $staffId])->assertSuccessful();

        // Act
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        // Assert
        $commission = $this->snapshot($owner)['commission'];
        $this->assertSame($this->ownerStaffId($owner), $firstStaffId);
        $this->assertCount(1, $commission);
        $this->assertSame([$staffId, 350, 1750], [$commission[0]['staff_id'], $commission[0]['percent'], $commission[0]['amount_in_cents']]);
    }

    public function test_team_barber_cannot_reopen(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $booking = $this->completedThroughTab($owner, ['staff_id' => $staffId]);
        $before = $this->snapshot($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/reopen");

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertSame($before, $this->snapshot($owner));
    }

    public function test_reopen_tab_action_refuses_a_team_barber(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->completedThroughTab($owner, ['staff_id' => $staffId]);
        $tabId = $this->snapshot($owner)['tabs'][0]['id'];
        $this->actingAsOwner($barber);

        // Assert
        $this->expectException(OwnerRequiredException::class);

        // Act
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => app(ReopenTab::class)->handle(new TabIdData(id: $tabId)));
    }

    public function test_owner_never_reopens_a_tab_of_another_barbershop(): void
    {
        // Arrange
        $other = $this->barbershop('navalha');
        $foreign = $this->completedThroughTab($other);
        $before = $this->snapshot($other);
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$foreign->id}/reopen");
        $refusal = null;
        try {
            app(CurrentTenant::class)->run($owner->tenant_id, fn () => app(ReopenTab::class)->handle(new TabIdData(id: $before['tabs'][0]['id'])));
        } catch (TabNotFoundException $exception) {
            $refusal = $exception;
        }

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'BOOKING_REQUEST_NOT_FOUND');
        $this->assertNotNull($refusal);
        $this->assertSame($before, $this->snapshot($other));
    }

    public function test_closed_period_refuses_reopen_and_changes_nothing(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->completedThroughTab($owner);
        $this->postJson('/api/finance/commission/closings', ['from' => '2026-10-01', 'to' => '2026-10-31'])->assertSuccessful();
        $before = $this->snapshot($owner);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/reopen");

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'COMMISSION_PERIOD_CLOSED');
        $this->assertSame('closed', $before['tabs'][0]['status']);
        $this->assertSame($before, $this->snapshot($owner));
    }

    public function test_legacy_completed_appointment_without_tab_reopens(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => app(LegacyCompletion::class)->handle(new BookingRequestIdData(id: $booking->id)));
        $before = $this->snapshot($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/reopen");

        // Assert
        $this->assertSame([[null], [null]], [array_column($before['revenue'], 'tab_id'), array_column($before['commission'], 'tab_id')]);
        $response->assertSuccessful()->assertJsonPath('status', 'confirmed');
        $after = $this->snapshot($owner);
        $this->assertSame([[], [], [], []], [$before['tabs'], $after['tabs'], $after['revenue'], $after['commission']]);
        $this->assertSame(['confirmed'], $after['booking_status']);
    }

    /** @param array<string, mixed> $attributes */
    private function completedThroughTab(User $owner, array $attributes = []): BookingRequest
    {
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed, attributes: $attributes);
        $this->actingAsOwner($owner);
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        return $booking;
    }

    /** @return array{price: int, cost: int, base: int, percent: int, commission: int} the only revenue and commission rows */
    private function ledgerValues(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function (): array {
            $revenue = RevenueEntry::query()->sole();
            $commission = CommissionEntry::query()->sole();

            return [
                'price' => $revenue->price_in_cents,
                'cost' => $revenue->cost_in_cents,
                'base' => $commission->base_in_cents,
                'percent' => $commission->percent,
                'commission' => $commission->amount_in_cents,
            ];
        });
    }

    private function rule(User $owner, string $service, int $percentInTenths, ?int $staffId = null): void
    {
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $this->serviceId($owner, $service),
            'staff_id' => $staffId,
            'percent' => $percentInTenths,
            'starts_on' => '2026-01-01',
        ])->assertSuccessful();
    }

    /** Turns on the system adjustment "Custo do serviço": the cost leaves the commission base. */
    private function activateServiceCostAdjustment(): void
    {
        $adjustment = collect($this->getJson('/api/finance/commission/adjustments')->assertSuccessful()->json())
            ->firstOrFail('system_key', CommissionAdjustment::SYSTEM_SERVICE_COST);
        $this->putJson("/api/finance/commission/adjustments/{$adjustment['id']}", [...$adjustment, 'active' => true])
            ->assertSuccessful()->assertJsonPath('active', true);
    }

    /** @param array<string, int> $values */
    private function changeService(User $owner, string $name, array $values): void
    {
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => Service::query()->where('name', $name)->firstOrFail()->update($values));
    }

    /** @return array<string, list<mixed>> every row of the owner's unit that a reopening may touch */
    private function snapshot(User $owner): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            'tabs' => Tab::query()->orderBy('id')->get()->toArray(),
            'items' => TabItem::query()->orderBy('id')->get()->toArray(),
            'payments' => TabPayment::query()->orderBy('id')->get()->toArray(),
            'revenue' => RevenueEntry::query()->orderBy('id')->get()->toArray(),
            'commission' => CommissionEntry::query()->orderBy('id')->get()->toArray(),
            'booking_status' => BookingRequest::query()->orderBy('id')->get()->map(fn (BookingRequest $booking): string => $booking->status->value)->all(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Closure;
use Domain\Finance\Models\CommissionAdjustment;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Tests\Support\LegacyCompletion;
use Domain\Sales\Models\TabItem;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Models\BookingSeries;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Service;
use Domain\Team\Models\StaffPermission;
use Domain\Team\Support\SeedStaffSchedule;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Gate of decision 0012: "Concluir" through the tab writes the same ledger rows as before.
 * Each case runs LegacyCompletion, keeps what it wrote, rolls back and then calls the real endpoint.
 */
final class CompleteParityTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const REVENUE_COLUMNS = ['booking_request_id', 'date', 'time', 'client_name', 'service_name', 'price_in_cents', 'cost_in_cents'];

    private const COMMISSION_COLUMNS = ['booking_request_id', 'staff_id', 'date', 'base_in_cents', 'percent', 'adjustments_json', 'amount_in_cents'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    /** @param Closure(self, User): array{0: BookingRequest, 1?: User} $arrange the booking and who concludes it (default: the owner) */
    #[DataProvider('fixtures')]
    public function test_completion_matches_the_legacy_ledger(Closure $arrange): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        [$booking, $actor] = [...$arrange($this, $owner), $owner];
        $legacy = $this->legacyOutcome($owner, $booking);
        $this->actingAsOwner($actor);

        // Act
        $response = $this->postJson("/api/schedule/requests/{$booking->id}/complete");

        // Assert
        $response->assertSuccessful();
        $this->assertSame($legacy['response'], $response->json());
        $this->assertSame($legacy['ledger'], $this->ledgerOf($booking));
        $this->assertSame($legacy['response']['price_in_cents'], (int) $this->itemsOf($owner, $booking)->sum('charged_in_cents'));
    }

    /** @return array<string, array{0: Closure}> */
    public static function fixtures(): array
    {
        return [
            '01 one service, no frozen price, no commission rule' => [static fn (self $t, User $o): array => [$t->visit($o, ['Corte'], null)]],
            '02 one service, frozen equals catalog, 50% rule' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);

                return [$t->visit($o, ['Corte'], 5000)];
            }],
            '03 one service, frozen below catalog' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);

                return [$t->visit($o, ['Corte'], 4321)];
            }],
            '04 one service, frozen above catalog' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);

                return [$t->visit($o, ['Corte'], 7777)];
            }],
            '05 one service, catalog changed after booking' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $booking = $t->visit($o, ['Corte'], 5000);
                $t->changeService($o, 'Corte', ['price_in_cents' => 8800, 'cost_in_cents' => 950]);

                return [$booking];
            }],
            '06 one service, frozen zero, 50% rule' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);

                return [$t->visit($o, ['Corte'], 0)];
            }],
            '07 one service, frozen zero, rule and active adjustment' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->adjustment(['stage' => 'before', 'kind' => 'fixed', 'applies_to' => 'price', 'value' => 300]);

                return [$t->visit($o, ['Corte'], 0)];
            }],
            '08 one service removed from the catalog after booking' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $booking = $t->visit($o, ['Corte'], null);
                app(CurrentTenant::class)->run($o->tenant_id, fn () => Service::query()->findOrFail($booking->service_id)->delete());

                return [$booking];
            }],
            '09 one service, old booking without service_ids' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);

                return [$t->visit($o, ['Corte'], null, ['service_ids' => null])];
            }],
            '10 two services, frozen equals the catalog sum' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->rule($o, 'Barba', 500);

                return [$t->visit($o, ['Corte', 'Barba'], 9000)];
            }],
            '11 two services, frozen differs from the catalog sum' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->rule($o, 'Barba', 500);
                $booking = $t->visit($o, ['Corte', 'Barba'], 9000);
                $t->changeService($o, 'Corte', ['price_in_cents' => 99900]);
                $t->changeService($o, 'Barba', ['price_in_cents' => 99900]);

                return [$booking];
            }],
            '12 two services, odd frozen price leaves a remainder' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 333);
                $t->rule($o, 'Barba', 333);

                return [$t->visit($o, ['Corte', 'Barba'], 9999)];
            }],
            '13 two services, frozen one cent' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->rule($o, 'Barba', 500);

                return [$t->visit($o, ['Corte', 'Barba'], 1)];
            }],
            '14 two services, frozen zero' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);

                return [$t->visit($o, ['Corte', 'Barba'], 0)];
            }],
            '15 two free services in the catalog, frozen above zero' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 600);
                $t->rule($o, 'Barba', 300);
                $t->changeService($o, 'Corte', ['price_in_cents' => 0]);
                $t->changeService($o, 'Barba', ['price_in_cents' => 0]);

                return [$t->visit($o, ['Corte', 'Barba'], 5001)];
            }],
            '16 two services, different percents' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->rule($o, 'Barba', 300);

                return [$t->visit($o, ['Corte', 'Barba'], null)];
            }],
            '17 three services, frozen differs, different percents' => [static function (self $t, User $o): array {
                $t->addEyebrowService($o);
                $t->rule($o, 'Corte', 500);
                $t->rule($o, 'Barba', 350);
                $t->rule($o, 'Sobrancelha', 125);

                return [$t->visit($o, ['Sobrancelha', 'Corte', 'Barba'], 10007)];
            }],
            '18 staff rule beats the general rule' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->rule($o, 'Corte', 420, $t->ownerStaffId($o));

                return [$t->visit($o, ['Corte'], 5000)];
            }],
            '19 percent adjustment after, on the commission' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->adjustment();

                return [$t->visit($o, ['Corte'], 5000)];
            }],
            '20 two active adjustments, one per staff and one general' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->adjustment(['staff_id' => $t->ownerStaffId($o), 'name' => 'Produtos', 'stage' => 'before', 'applies_to' => 'price', 'value' => 100]);
                $t->adjustment();

                return [$t->visit($o, ['Corte'], 5000)];
            }],
            '21 team barber concludes own appointment' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                [$barber, $staffId] = $t->barberStaff($o);
                // Without see_prices the RedactMoneyForStaff middleware blanks the money of the answer (not of the ledger).
                app(CurrentTenant::class)->run($o->tenant_id, fn () => StaffPermission::query()->where('staff_id', $staffId)->firstOrFail()->update(['see_prices' => true]));

                return [$t->visit($o, ['Corte'], 5000, ['staff_id' => $staffId]), $barber];
            }],
            '22 owner concludes a team barber appointment with a long service name' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                [, $staffId] = $t->barberStaff($o);

                return [$t->visit($o, ['Corte', 'Barba'], 9000, [
                    'staff_id' => $staffId,
                    'service_name' => 'Corte degradê com navalha + Barba completa com toalha quente e hidratação',
                ])];
            }],
            '23a fit-in' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);

                return [$t->visit($o, ['Corte'], 5000, ['is_fit_in' => true])];
            }],
            '23b occurrence of a series' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);

                return [$t->visit($o, ['Corte'], 5000, ['series_id' => $t->seriesId($o)])];
            }],
            '24 reassigned to another barber before concluding' => [static function (self $t, User $o): array {
                [, $staffId] = $t->barberStaff($o);
                app(CurrentTenant::class)->run($o->tenant_id, fn () => SeedStaffSchedule::forStaff($o->tenant_id, $staffId));
                $t->rule($o, 'Corte', 500);
                $t->rule($o, 'Corte', 350, $staffId);
                $booking = $t->visit($o, ['Corte'], 5000);
                $t->postJson("/api/schedule/requests/{$booking->id}/reassign", ['staff_id' => $staffId])
                    ->assertSuccessful()->assertJsonPath('staff_id', $staffId);

                return [$booking];
            }],
            '25 two services with different costs, service cost adjustment active' => [static function (self $t, User $o): array {
                $t->rule($o, 'Corte', 500);
                $t->rule($o, 'Barba', 300);
                $t->activateServiceCostAdjustment();

                return [$t->visit($o, ['Corte', 'Barba'], 8000)];
            }],
        ];
    }

    public function test_reassigned_appointment_pays_the_current_barber(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        [, $staffId] = $this->barberStaff($owner);
        $this->rule($owner, 'Corte', 500);
        $this->rule($owner, 'Corte', 350, $staffId);
        $booking = $this->visit($owner, ['Corte'], 5000);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => $booking->update(['staff_id' => $staffId]));

        // Act
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        // Assert
        $commission = $this->ledgerOf($booking)['commission'];
        $this->assertSame([$staffId, 1750], [$commission['staff_id'], $commission['amount_in_cents']]);
    }

    public function test_frozen_price_is_split_across_items_with_exact_sum(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $this->addEyebrowService($owner);
        $two = $this->visit($owner, ['Corte', 'Barba'], 9999, ['starts_at' => '10:00', 'ends_at' => '11:15']);
        $three = $this->visit($owner, ['Sobrancelha', 'Corte', 'Barba'], 10007);
        $legacyTwo = $this->legacyOutcome($owner, $two);
        $legacyThree = $this->legacyOutcome($owner, $three);

        // Act
        $this->postJson("/api/schedule/requests/{$two->id}/complete")->assertSuccessful();
        $this->postJson("/api/schedule/requests/{$three->id}/complete")->assertSuccessful();

        // Assert
        $itemsOfTwo = $this->itemsOf($owner, $two);
        $this->assertSame([5000, 4000], $itemsOfTwo->pluck('list_price_in_cents')->all());
        $this->assertSame([5555, 4444], $itemsOfTwo->pluck('charged_in_cents')->all());
        $itemsOfThree = $this->itemsOf($owner, $three);
        $this->assertSame([1999, 5000, 4000], $itemsOfThree->pluck('list_price_in_cents')->all());
        $this->assertSame(10007, $itemsOfThree->sum('charged_in_cents'));
        $this->assertSame($legacyTwo['ledger'], $this->ledgerOf($two));
        $this->assertSame($legacyThree['ledger'], $this->ledgerOf($three));
    }

    public function test_zero_price_and_adjusted_commission_match_legacy(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $this->rule($owner, 'Corte', 500);
        $this->adjustment();
        $free = $this->visit($owner, ['Corte'], 0, ['starts_at' => '10:00', 'ends_at' => '10:45']);
        $paid = $this->visit($owner, ['Corte'], 5000);
        $legacyFree = $this->legacyOutcome($owner, $free);
        $legacyPaid = $this->legacyOutcome($owner, $paid);

        // Act
        $this->postJson("/api/schedule/requests/{$free->id}/complete")->assertSuccessful();
        $this->postJson("/api/schedule/requests/{$paid->id}/complete")->assertSuccessful();

        // Assert
        $freeLedger = $this->ledgerOf($free);
        $paidLedger = $this->ledgerOf($paid);
        $this->assertSame($legacyFree['ledger'], $freeLedger);
        $this->assertSame($legacyPaid['ledger'], $paidLedger);
        $this->assertSame([0, 0], [$freeLedger['revenue']['price_in_cents'], $freeLedger['commission']['amount_in_cents']]);
        $this->assertSame([5000, 2400], [$paidLedger['revenue']['price_in_cents'], $paidLedger['commission']['amount_in_cents']]);
    }

    /**
     * What the old "Concluir" answers and writes for this booking; everything it did is rolled back.
     *
     * @return array{response: array<string, mixed>, ledger: array{revenue: array<string, mixed>, commission: array<string, mixed>}}
     */
    private function legacyOutcome(User $owner, BookingRequest $booking): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, function () use ($booking): array {
            DB::beginTransaction();
            try {
                $completed = app(LegacyCompletion::class)->handle(new BookingRequestIdData(id: $booking->id));

                return ['response' => $completed->toArray(), 'ledger' => $this->ledgerOf($booking)];
            } finally {
                DB::rollBack();
            }
        });
    }

    /**
     * The only revenue row and the only commission row of the booking, as stored.
     *
     * @return array{revenue: array<string, mixed>, commission: array<string, mixed>}
     */
    private function ledgerOf(BookingRequest $booking): array
    {
        return [
            'revenue' => (array) DB::table('revenue_entries')->where('booking_request_id', $booking->id)->sole(self::REVENUE_COLUMNS),
            'commission' => (array) DB::table('commission_entries')->where('booking_request_id', $booking->id)->sole(self::COMMISSION_COLUMNS),
        ];
    }

    /** @return Collection<int, TabItem> */
    private function itemsOf(User $owner, BookingRequest $booking): Collection
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn () => TabItem::query()
            ->whereHas('tab', fn ($tab) => $tab->where('booking_request_id', $booking->id))
            ->orderBy('id')
            ->get());
    }

    /**
     * Confirmed appointment of today at 15:00.
     *
     * @param  list<string>  $services
     * @param  array<string, mixed>  $attributes
     */
    private function visit(User $owner, array $services, ?int $frozenPriceInCents, array $attributes = []): BookingRequest
    {
        $ids = array_map(fn (string $name): int => $this->serviceId($owner, $name), $services);

        return $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed, attributes: [
            'service_id' => $ids[0],
            'service_ids' => $ids,
            'service_name' => implode(' + ', $services),
            'price_in_cents' => $frozenPriceInCents,
            ...$attributes,
        ]);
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

    /** @param array<string, mixed> $overrides default: 4% off the commission, for everyone */
    private function adjustment(array $overrides = []): void
    {
        $this->postJson('/api/finance/commission/adjustments', [
            'staff_id' => null,
            'name' => 'Taxa cartão',
            'stage' => 'after',
            'kind' => 'percent',
            'applies_to' => 'commission',
            'value' => 40,
            'active' => true,
            'starts_on' => '2026-01-01',
            ...$overrides,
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

    private function addEyebrowService(User $owner): void
    {
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => Service::query()->create([
            'name' => 'Sobrancelha', 'duration_minutes' => 15, 'price_in_cents' => 1999, 'cost_in_cents' => 150, 'position' => 3,
        ]));
    }

    private function seriesId(User $owner): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => BookingSeries::query()->create([
            'staff_id' => $this->ownerStaffId($owner), 'periodicity' => 'weekly', 'occurrences' => 4, 'starts_on' => '2026-10-19',
        ])->id);
    }
}

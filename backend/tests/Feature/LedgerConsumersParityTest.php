<?php

declare(strict_types=1);

namespace Tests\Feature;

use Closure;
use Domain\Identity\Models\User;
use Domain\Orchestrator\BrandReport\Notifications\BrandReportNotification;
use Domain\Orchestrator\CommissionReport\Notifications\CommissionReportNotification;
use Domain\Orchestrator\HistoryReport\Notifications\HistoryReportNotification;
use Domain\Orchestrator\Tab\Tests\Support\LegacyCompletion;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\StaffPermission;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * AC12 of decision 0012: whoever reads the ledger answers the same numbers for rows written the old way
 * (tab_id NULL) and rows written through the tab. Each parity test concludes the same four appointments with
 * LegacyCompletion (set A), reads every consumer, rolls back and concludes them through the endpoint (set B).
 *
 * Hand-calculated appointments (Corte 50%, Barba 30%; two services pay one percent weighted by the catalog prices
 * 5000:4000 and rounded to tenths: (500 * 5 + 300 * 4) / 9 = 411.1 -> 41.1%). An active adjustment takes 4% off each
 * commission, rounded only at the end:
 * 1. owner,  Corte,         5000 -> 5000 * 50%   = 2500   * 96% = 2400,               cost 600
 * 2. owner,  Corte + Barba, 9000 -> 9000 * 41.1% = 3699   * 96% = 3551.04  -> 3551,   cost 1000
 * 3. barber, Corte,         4000 -> 4000 * 50%   = 2000   * 96% = 1920,               cost 600
 * 4. barber, Corte + Barba, 7200 -> 7200 * 41.1% = 2959.2 * 96% = 2840.832 -> 2841,   cost 1000
 */
final class LedgerConsumersParityTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const PERIOD = ['from' => '2026-10-01', 'to' => '2026-10-31'];

    private const QUERY = 'from=2026-10-01&to=2026-10-31';

    private const REVENUE = 25200;

    private const COUNT = 4;

    private const AVERAGE_TICKET = 6300;

    private const COSTS = 3200;

    private const COMMISSION = 10712;

    private const OWNER_COMMISSION = 5951;

    private const BARBER_COMMISSION = 4761;

    private User $owner;

    private User $barber;

    private int $barberStaffId;

    /** @var list<BookingRequest> */
    private array $bookings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');

        $this->owner = $this->barbershop();
        $this->actingAsOwner($this->owner);
        [$this->barber, $this->barberStaffId] = $this->barberStaff($this->owner);
        $this->rule('Corte', 500);
        $this->rule('Barba', 300);
        $this->adjustment();
        $ownerStaffId = $this->ownerStaffId($this->owner);
        $this->bookings = [
            $this->visit('10:00', $ownerStaffId, ['Corte'], 5000),
            $this->visit('11:00', $ownerStaffId, ['Corte', 'Barba'], 9000),
            $this->visit('13:00', $this->barberStaffId, ['Corte'], 4000),
            $this->visit('14:00', $this->barberStaffId, ['Corte', 'Barba'], 7200),
        ];
    }

    public function test_history_month_csv_and_brand_report_do_not_change(): void
    {
        // Arrange
        $legacy = $this->readFromLegacyLedger(fn (): array => $this->revenueConsumers());

        // Act
        $this->concludeThroughEndpoint($this->bookings);
        $current = $this->revenueConsumers();

        // Assert
        $this->assertOnlyTabRows();
        $this->assertSame($legacy, $current);
        $this->assertRevenueTotals($current);
    }

    public function test_commission_report_and_closing_do_not_change(): void
    {
        // Arrange
        $legacy = $this->readFromLegacyLedger(fn (): array => $this->commissionConsumers());

        // Act
        $this->concludeThroughEndpoint($this->bookings);
        $current = $this->commissionConsumers();

        // Assert
        $this->assertOnlyTabRows();
        // The report also exposes the key of the row: it is the only field allowed to differ between the two sets.
        foreach (['owner_report', 'owner_report_of_barber', 'barber_final_report', 'barber_full_report', 'report_after_closing'] as $report) {
            // The "final" view of the barber hides the breakdown: the key is left out of the comparison, whatever it carries.
            $checksKey = $report !== 'barber_final_report';
            foreach ($legacy[$report]['entries'] as $index => $entry) {
                if ($checksKey) {
                    $this->assertNull($entry['tab_id']);
                }
                unset($legacy[$report]['entries'][$index]['tab_id']);
            }
            foreach ($current[$report]['entries'] as $index => $entry) {
                if ($checksKey) {
                    $this->assertIsInt($entry['tab_id']);
                }
                unset($current[$report]['entries'][$index]['tab_id']);
            }
        }
        $this->assertSame($legacy, $current);

        $this->assertSame(self::COMMISSION, $current['owner_report']['total_amount_in_cents']);
        $this->assertSame([2400, 3551, 1920, 2841], array_column($current['owner_report']['entries'], 'amount_in_cents'));
        // 4% of 2500, 3699, 2000 and 2959.2.
        $this->assertSame([100, 148, 80, 118], $this->deductionsOf($current['owner_report']));
        $this->assertSame([80, 118], $this->deductionsOf($current['barber_full_report']));
        $this->assertSame(self::BARBER_COMMISSION, $current['owner_report_of_barber']['total_amount_in_cents']);
        $this->assertSame(self::BARBER_COMMISSION, $current['barber_final_report']['total_amount_in_cents']);
        $this->assertSame([1920, 2841], array_column($current['barber_final_report']['entries'], 'amount_in_cents'));
        $this->assertSame([null, null], array_column($current['barber_final_report']['entries'], 'base_in_cents'));
        $this->assertSame(self::BARBER_COMMISSION, $current['barber_full_report']['total_amount_in_cents']);
        $this->assertSame([4000, 7200], array_column($current['barber_full_report']['entries'], 'base_in_cents'));
        $this->assertCount(self::COUNT + 1, $this->csvLines($current['owner_csv']));
        $this->assertCount(2 + 1, $this->csvLines($current['barber_csv']));
        $this->assertStringContainsString(';72,00;28,41;', $current['barber_csv']);
        $this->assertCount(1, $current['closings']);
        $closingIds = array_column($current['report_after_closing']['entries'], 'closing_id');
        $this->assertSame(array_fill(0, self::COUNT, $current['closing']['id']), $closingIds);
    }

    public function test_mixed_legacy_and_tab_rows_add_up(): void
    {
        // Arrange: one appointment of each barber and of each size on each side.
        [$first, $second, $third, $fourth] = $this->bookings;
        $this->concludeWithLegacy([$first, $fourth]);

        // Act
        $this->concludeThroughEndpoint([$second, $third]);
        $revenue = $this->revenueConsumers();
        $commission = $this->commissionConsumers();

        // Assert
        $tabIds = DB::table('revenue_entries')->orderBy('time')->pluck('tab_id')->all();
        $this->assertSame([true, false, false, true], array_map(is_null(...), $tabIds));
        $this->assertSame(2, DB::table('commission_entries')->whereNull('tab_id')->count());
        $this->assertSame(2, DB::table('commission_entries')->whereNotNull('tab_id')->count());

        $this->assertRevenueTotals($revenue);
        $this->assertSame(self::COMMISSION, $commission['owner_report']['total_amount_in_cents']);
        $this->assertCount(self::COUNT, $commission['owner_report']['entries']);
        $this->assertSame(self::BARBER_COMMISSION, $commission['barber_final_report']['total_amount_in_cents']);
        $this->assertSame(self::BARBER_COMMISSION, $commission['barber_full_report']['total_amount_in_cents']);
        $this->assertCount(self::COUNT + 1, $this->csvLines($commission['owner_csv']));
        $this->assertSame(
            array_fill(0, self::COUNT, $commission['closing']['id']),
            array_column($commission['report_after_closing']['entries'], 'closing_id'),
        );
        $this->assertSame(self::COMMISSION, $commission['report_after_closing']['total_amount_in_cents']);
    }

    /**
     * The amount of the only adjustment of each entry of a commission report.
     *
     * @param  array<string, mixed>  $report
     * @return list<int>
     */
    private function deductionsOf(array $report): array
    {
        return array_map(function (array $entry): int {
            $this->assertCount(1, $entry['adjustments']);

            return $entry['adjustments'][0]['amount_in_cents'];
        }, $report['entries']);
    }

    /** @param array<string, mixed> $read the answer of revenueConsumers() */
    private function assertRevenueTotals(array $read): void
    {
        $this->assertSame(
            ['total_in_cents' => self::REVENUE, 'count' => self::COUNT, 'average_ticket_in_cents' => self::AVERAGE_TICKET],
            $read['history']['summary'],
        );
        $this->assertSame([7200, 4000, 9000, 5000], array_column($read['history']['items'], 'price_in_cents'));
        $this->assertSame(self::REVENUE, $read['month_to_date']['revenue_in_cents']);
        $this->assertSame(self::COSTS, $read['month_to_date']['expenses']['service_costs_in_cents']);
        $this->assertCount(self::COUNT + 1, $this->csvLines($read['history_csv']));
        $this->assertStringContainsString(';"Corte + Barba";72,00', $read['history_csv']);
        $this->assertSame(
            ['revenue_in_cents' => self::REVENUE, 'count' => self::COUNT, 'average_ticket_in_cents' => self::AVERAGE_TICKET, 'commission_in_cents' => self::COMMISSION],
            $read['brand_report']['total'],
        );
        $this->assertSame(
            [self::OWNER_COMMISSION, self::BARBER_COMMISSION],
            array_column($read['brand_report']['people'], 'commission_in_cents'),
        );
        $this->assertStringContainsString('252,00;4;63,00;107,12', $read['brand_csv']);
    }

    /** @return array<string, mixed> history, month to date, brand report and the two CSVs, as the owner */
    private function revenueConsumers(): array
    {
        $this->actingAsOwner($this->owner);

        return [
            'history' => $this->getJson('/api/finance/history?'.self::QUERY)->assertOk()->json(),
            'month_to_date' => $this->getJson('/api/finance/month-to-date')->assertOk()->json(),
            'history_csv' => $this->emailedCsv($this->owner, '/api/finance/history/report', HistoryReportNotification::class),
            'brand_report' => $this->getJson('/api/finance/brand/report?'.self::QUERY)->assertOk()->json(),
            'brand_csv' => $this->emailedCsv($this->owner, '/api/finance/brand/report', BrandReportNotification::class),
        ];
    }

    /**
     * Commission report (owner and both views of the barber), its CSV and the closing of the period.
     *
     * @return array<string, mixed>
     */
    private function commissionConsumers(): array
    {
        $url = '/api/finance/commission/report?'.self::QUERY;
        $this->actingAsOwner($this->owner);
        $read = [
            'owner_report' => $this->getJson($url)->assertOk()->json(),
            'owner_report_of_barber' => $this->getJson("{$url}&staff_id={$this->barberStaffId}")->assertOk()->json(),
            'owner_csv' => $this->emailedCsv($this->owner, '/api/finance/commission/report', CommissionReportNotification::class),
        ];

        foreach (['final', 'full'] as $view) {
            $this->letBarberSee($view);
            $this->actingAsOwner($this->barber);
            $read["barber_{$view}_report"] = $this->getJson($url)->assertOk()->json();
        }
        $read['barber_csv'] = $this->emailedCsv($this->barber, '/api/finance/commission/report', CommissionReportNotification::class);

        $this->actingAsOwner($this->owner);

        return [
            ...$read,
            'closing' => $this->postJson('/api/finance/commission/closings', self::PERIOD)->assertSuccessful()->json(),
            'closings' => $this->getJson('/api/finance/commission/closings')->assertOk()->json(),
            'report_after_closing' => $this->getJson($url)->assertOk()->json(),
        ];
    }

    /** Asks for the report on its route and returns the CSV attached to the e-mail (the queue runs in sync). */
    private function emailedCsv(User $user, string $url, string $notification): string
    {
        Notification::fake();
        $this->postJson($url, self::PERIOD)->assertSuccessful();
        $csv = (string) Notification::sent($user, $notification)->sole()->toMail($user)->rawAttachments[0]['data'];
        $this->assertNotSame('', $csv);

        return $csv;
    }

    /** @return list<string> */
    private function csvLines(string $csv): array
    {
        return explode("\r\n", trim($csv));
    }

    /**
     * Concludes the four appointments the old way, reads the consumers and rolls everything back.
     *
     * @param  Closure(): array<string, mixed>  $consumers
     * @return array<string, mixed>
     */
    private function readFromLegacyLedger(Closure $consumers): array
    {
        DB::beginTransaction();
        try {
            $this->concludeWithLegacy($this->bookings);
            $this->assertSame(array_fill(0, self::COUNT, null), DB::table('revenue_entries')->pluck('tab_id')->all());
            $this->assertSame(array_fill(0, self::COUNT, null), DB::table('commission_entries')->pluck('tab_id')->all());

            return $consumers();
        } finally {
            DB::rollBack();
        }
    }

    /** @param list<BookingRequest> $bookings */
    private function concludeWithLegacy(array $bookings): void
    {
        app(CurrentTenant::class)->run($this->owner->tenant_id, function () use ($bookings): void {
            foreach ($bookings as $booking) {
                app(LegacyCompletion::class)->handle(new BookingRequestIdData(id: $booking->id));
            }
        });
    }

    /** @param list<BookingRequest> $bookings */
    private function concludeThroughEndpoint(array $bookings): void
    {
        $this->actingAsOwner($this->owner);
        foreach ($bookings as $booking) {
            $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();
        }
    }

    private function assertOnlyTabRows(): void
    {
        foreach (['revenue_entries', 'commission_entries'] as $table) {
            $this->assertSame(self::COUNT, DB::table($table)->count());
            $this->assertSame(self::COUNT, DB::table($table)->whereNotNull('tab_id')->distinct()->count('tab_id'));
        }
    }

    private function letBarberSee(string $view): void
    {
        app(CurrentTenant::class)->run($this->owner->tenant_id, fn () => StaffPermission::query()
            ->where('staff_id', $this->barberStaffId)
            ->firstOrFail()
            ->update(['see_own_commission' => true, 'commission_view' => $view]));
    }

    private function rule(string $service, int $percentInTenths): void
    {
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $this->serviceId($this->owner, $service),
            'staff_id' => null,
            'percent' => $percentInTenths,
            'starts_on' => '2026-01-01',
        ])->assertSuccessful();
    }

    /** 4% off the commission, for everyone. */
    private function adjustment(): void
    {
        $this->postJson('/api/finance/commission/adjustments', [
            'staff_id' => null,
            'name' => 'Card fee',
            'stage' => 'after',
            'kind' => 'percent',
            'applies_to' => 'commission',
            'value' => 40,
            'active' => true,
            'starts_on' => '2026-01-01',
        ])->assertSuccessful();
    }

    /**
     * Confirmed appointment of today.
     *
     * @param  list<string>  $services
     */
    private function visit(string $startsAt, int $staffId, array $services, int $frozenPriceInCents): BookingRequest
    {
        $ids = array_map(fn (string $name): int => $this->serviceId($this->owner, $name), $services);

        return $this->bookingRequest($this->owner, '2026-10-19', $startsAt, BookingStatus::Confirmed, attributes: [
            'staff_id' => $staffId,
            'service_id' => $ids[0],
            'service_ids' => $ids,
            'service_name' => implode(' + ', $services),
            'price_in_cents' => $frozenPriceInCents,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Finance\Actions\RecordCommissionEntry;
use Domain\Finance\Actions\RecordServiceRevenue;
use Domain\Finance\Data\RecordCommissionData;
use Domain\Finance\Data\RecordRevenueData;
use Domain\Sales\Data\TabClosingData;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Tenant\Context\TenantClock;

/**
 * Step of CloseTab: writes the revenue row and the commission row of a tab. Money always comes from the tab: the
 * revenue is the one the closing froze (`revenue_in_cents`, the charged items without the tip, less the tab discount)
 * and the commission has a base of its own, built from the service lines.
 * With an appointment, names, time and professional come from it (it may have changed hands). A walk-in sale is dated
 * now and only pays commission when it has a service and a professional.
 */
final class RecordTabLedger
{
    private const SERVICE_NAME_MAX_LENGTH = 60;

    public function __construct(
        private readonly RecordServiceRevenue $recordRevenue,
        private readonly RecordCommissionEntry $recordCommission,
        private readonly TenantClock $clock,
    ) {}

    public function handle(TabClosingData $closing, ?BookingRequestData $request): void
    {
        if ($request === null) {
            $this->recordWalkIn($closing);

            return;
        }

        $this->recordRevenue->handle(new RecordRevenueData(
            booking_request_id: $request->id,
            date: $request->date,
            time: $request->starts_at,
            client_name: $request->client_name,
            service_name: mb_substr($request->service_name, 0, self::SERVICE_NAME_MAX_LENGTH),
            price_in_cents: $closing->revenue_in_cents,
            cost_in_cents: $closing->cost_in_cents,
            tab_id: $closing->tab->id,
        ));
        $this->recordCommission($closing, $request->id, (int) $request->staff_id, $request->date);
    }

    private function recordWalkIn(TabClosingData $closing): void
    {
        $now = $this->clock->now();
        $this->recordRevenue->handle(new RecordRevenueData(
            booking_request_id: null,
            date: $now->toDateString(),
            time: $now->format('H:i'),
            client_name: $closing->tab->client_name ?? (string) __('sales.walk_in_client_name'),
            service_name: $closing->service_name,
            price_in_cents: $closing->revenue_in_cents,
            cost_in_cents: $closing->cost_in_cents,
            tab_id: $closing->tab->id,
        ));
        if ($closing->service_lines && $closing->staff_id !== null) {
            $this->recordCommission($closing, null, $closing->staff_id, $now->toDateString());
        }
    }

    /**
     * The base is what the service lines are really worth: products never enter it, the tip neither (it is no service
     * line), a courtesy is already 0 (AC35) and the share each line took of the tab discount comes off (AC36, AC38).
     * The cost goes with the lines that formed the base; the revenue keeps the cost of every service of the tab
     * (the courtesy was done, the material was spent), which is why the two are not the same number.
     */
    private function recordCommission(TabClosingData $closing, ?int $bookingRequestId, int $staffId, string $date): void
    {
        $lines = $this->commissionLines($closing->service_lines);

        $this->recordCommission->handle(new RecordCommissionData(
            booking_request_id: $bookingRequestId,
            staff_id: $staffId,
            date: $date,
            price_in_cents: array_sum(array_map(
                static fn (array $line): int => $line['charged_in_cents'] - $line['tab_discount_share_in_cents'],
                $lines,
            )),
            // The cost comes from the same lines as the base: the system adjustment "Custo do serviço" takes it off
            // the base (Finance\Support\CommissionCalculator), so the cost of a courtesy would put that line back in.
            cost_in_cents: array_sum(array_column($lines, 'cost_in_cents')),
            service_lines: array_map(static fn (array $line): array => [
                'service_id' => $line['service_id'],
                'catalog_price_in_cents' => $line['catalog_price_in_cents'],
            ], $lines),
            tab_id: $closing->tab->id,
        ));
    }

    /**
     * ACN14: a service in courtesy stays out of the lines sent to the calculation while another service is charged.
     * With several lines the percent is the average weighted by the catalog prices of all of them
     * (Finance\Actions\CalculateCommission), so a line worth 0 would pull the percent of the charged one. When every
     * service is a courtesy the lines go as they are: the base is 0 either way, and the percent stays the real one.
     *
     * @param  list<array{service_id: int, catalog_price_in_cents: int, charged_in_cents: int, tab_discount_share_in_cents: int, is_courtesy: bool, cost_in_cents: int, name: string}>  $serviceLines
     * @return list<array{service_id: int, catalog_price_in_cents: int, charged_in_cents: int, tab_discount_share_in_cents: int, is_courtesy: bool, cost_in_cents: int, name: string}>
     */
    private function commissionLines(array $serviceLines): array
    {
        $charged = array_values(array_filter($serviceLines, static fn (array $line): bool => ! $line['is_courtesy']));

        return $charged === [] ? $serviceLines : $charged;
    }
}

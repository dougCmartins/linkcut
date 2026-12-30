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
 * Step of CloseTab: writes the revenue row and the commission row of a tab. Money always comes from the tab.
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

    /** The base is the sum of the service items: products never enter it. */
    private function recordCommission(TabClosingData $closing, ?int $bookingRequestId, int $staffId, string $date): void
    {
        $this->recordCommission->handle(new RecordCommissionData(
            booking_request_id: $bookingRequestId,
            staff_id: $staffId,
            date: $date,
            price_in_cents: array_sum(array_column($closing->service_lines, 'charged_in_cents')),
            cost_in_cents: $closing->cost_in_cents,
            service_lines: array_map(static fn (array $line): array => [
                'service_id' => $line['service_id'],
                'catalog_price_in_cents' => $line['catalog_price_in_cents'],
            ], $closing->service_lines),
            tab_id: $closing->tab->id,
        ));
    }
}

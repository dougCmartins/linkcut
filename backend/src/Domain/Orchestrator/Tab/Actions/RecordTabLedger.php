<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Finance\Actions\RecordCommissionEntry;
use Domain\Finance\Actions\RecordServiceRevenue;
use Domain\Finance\Data\RecordCommissionData;
use Domain\Finance\Data\RecordRevenueData;
use Domain\Sales\Data\TabClosingData;
use Domain\Schedule\Data\BookingRequestData;

/**
 * Step of CloseTab: one revenue row and one commission row for the tab of an appointment.
 * Names, time and professional come from the appointment (it may have changed hands), money comes from the tab.
 */
final class RecordTabLedger
{
    private const SERVICE_NAME_MAX_LENGTH = 60;

    public function __construct(
        private readonly RecordServiceRevenue $recordRevenue,
        private readonly RecordCommissionEntry $recordCommission,
    ) {}

    public function handle(TabClosingData $closing, BookingRequestData $request): void
    {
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

        $this->recordCommission->handle(new RecordCommissionData(
            booking_request_id: $request->id,
            staff_id: (int) $request->staff_id,
            date: $request->date,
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

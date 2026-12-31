<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Data;

use Domain\Cashier\Enums\CashSessionStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/**
 * A cash session with its totals, amounts in cents. Movements come newest first; null in lists, which do not read
 * them. `cash_payments` (the cash sales of the session, newest first) comes only with the detail of one session.
 */
final class CashierSessionData extends Data
{
    /**
     * @param  DataCollection<int, CashierMovementData>|null  $movements
     * @param  DataCollection<int, CashPaymentLineData>|null  $cash_payments
     */
    public function __construct(
        public readonly int $id,
        public readonly CashSessionStatus $status,
        public readonly string $business_date,
        public readonly bool $is_from_previous_day,
        public readonly int $opening_in_cents,
        public readonly ?string $note,
        public readonly string $opened_at,
        public readonly ?string $closed_at,
        public readonly ?string $reopened_at,
        public readonly int $cash_sales_in_cents,
        public readonly int $supplies_in_cents,
        public readonly int $withdrawals_in_cents,
        public readonly int $expenses_in_cents,
        public readonly int $advances_in_cents,
        public readonly int $expected_in_cents,
        public readonly ?int $counted_in_cents,
        public readonly ?int $difference_in_cents,
        public readonly ?int $carry_over_in_cents,
        public readonly ?string $closing_note,
        #[DataCollectionOf(CashierMovementData::class)]
        public readonly ?DataCollection $movements,
        #[DataCollectionOf(CashPaymentLineData::class)]
        public readonly ?DataCollection $cash_payments = null,
    ) {}
}

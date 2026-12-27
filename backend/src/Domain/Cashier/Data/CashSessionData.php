<?php

declare(strict_types=1);

namespace Domain\Cashier\Data;

use Domain\Cashier\Enums\CashSessionStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** A cash session as recorded. `movements` is null except in ShowCashSession and ListAllCashSessions. */
final class CashSessionData extends Data
{
    /** @param DataCollection<int, CashMovementData>|null $movements */
    public function __construct(
        public readonly int $id,
        public readonly CashSessionStatus $status,
        public readonly string $business_date,
        public readonly int $opening_in_cents,
        public readonly ?string $note,
        public readonly string $opened_at,
        public readonly int $opened_by,
        public readonly ?string $closed_at,
        public readonly ?int $closed_by,
        public readonly int $cash_sales_in_cents,
        public readonly ?int $expected_in_cents,
        public readonly ?int $counted_in_cents,
        public readonly ?int $difference_in_cents,
        public readonly ?int $carry_over_in_cents,
        public readonly ?string $closing_note,
        public readonly ?string $reopened_at,
        public readonly ?int $reopened_by,
        #[DataCollectionOf(CashMovementData::class)]
        public readonly ?DataCollection $movements = null,
    ) {}
}

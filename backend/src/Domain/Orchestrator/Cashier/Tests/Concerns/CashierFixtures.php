<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Concerns;

use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashSession;

/** Cash sessions written straight to the database. Call it inside `CurrentTenant::run`. */
trait CashierFixtures
{
    /** @param array<string, mixed> $attributes */
    protected function cashSession(string $businessDate, array $attributes = []): CashSession
    {
        return CashSession::query()->create([
            'status' => CashSessionStatus::Open,
            'open_guard' => 1,
            'business_date' => $businessDate,
            'opening_in_cents' => 0,
            'opened_at' => now(),
            'opened_by' => 1,
            'cash_sales_in_cents' => 0,
            ...$attributes,
        ]);
    }
}

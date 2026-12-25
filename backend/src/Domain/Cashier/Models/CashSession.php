<?php

declare(strict_types=1);

namespace Domain\Cashier\Models;

use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A cash session (caixa) of the unit, from opening to closing. `open_guard` is 1 while open and null once closed. */
final class CashSession extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'status',
        'open_guard',
        'business_date',
        'opening_in_cents',
        'note',
        'opened_at',
        'opened_by',
        'closed_at',
        'closed_by',
        'cash_sales_in_cents',
        'expected_in_cents',
        'counted_in_cents',
        'difference_in_cents',
        'carry_over_in_cents',
        'closing_note',
        'reopened_at',
        'reopened_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CashSessionStatus::class,
            'open_guard' => 'integer',
            'business_date' => 'date:Y-m-d',
            'opening_in_cents' => 'integer',
            'opened_at' => 'datetime',
            'opened_by' => 'integer',
            'closed_at' => 'datetime',
            'closed_by' => 'integer',
            'cash_sales_in_cents' => 'integer',
            'expected_in_cents' => 'integer',
            'counted_in_cents' => 'integer',
            'difference_in_cents' => 'integer',
            'carry_over_in_cents' => 'integer',
            'reopened_at' => 'datetime',
            'reopened_by' => 'integer',
        ];
    }

    /** @return HasMany<CashMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    /** @param Builder<self> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('open_guard', 1);
    }
}

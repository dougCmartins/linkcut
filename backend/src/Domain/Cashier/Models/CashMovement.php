<?php

declare(strict_types=1);

namespace Domain\Cashier\Models;

use Domain\Cashier\Enums\CashMovementKind;
use Domain\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** Money put in or taken out of a cash session by hand. */
final class CashMovement extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'cash_session_id',
        'kind',
        'amount_in_cents',
        'description',
        'staff_id',
        'one_off_expense_id',
        'occurred_on',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'cash_session_id' => 'integer',
            'kind' => CashMovementKind::class,
            'amount_in_cents' => 'integer',
            'staff_id' => 'integer',
            'one_off_expense_id' => 'integer',
            'occurred_on' => 'date:Y-m-d',
            'created_by' => 'integer',
        ];
    }
}

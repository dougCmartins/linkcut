<?php

declare(strict_types=1);

namespace Domain\Team\Models;

use Domain\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** Hours of one barber for a period of dates (Y-m-d, both inclusive), replacing the weekly hours inside it. */
final class StaffHourOverride extends Model
{
    use BelongsToTenant;

    protected $table = 'staff_hour_overrides';

    protected $fillable = [
        'tenant_id',
        'staff_id',
        'starts_on',
        'ends_on',
        'is_open',
        'opens_at',
        'closes_at',
        'break_starts_at',
        'break_ends_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'staff_id' => 'integer',
            'is_open' => 'boolean',
        ];
    }
}

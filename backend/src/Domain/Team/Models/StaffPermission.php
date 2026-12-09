<?php

declare(strict_types=1);

namespace Domain\Team\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Boolean keys the owner toggles per barber. All default to false. */
final class StaffPermission extends Model
{
    protected $fillable = [
        'staff_id',
        'see_prices',
        'see_own_commission',
        'see_unit_agenda',
        'commission_view',
        'manage_own_blocks',
    ];

    protected function casts(): array
    {
        return [
            'see_prices' => 'boolean',
            'see_own_commission' => 'boolean',
            'see_unit_agenda' => 'boolean',
            'manage_own_blocks' => 'boolean',
        ];
    }

    /** @return BelongsTo<Staff, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}

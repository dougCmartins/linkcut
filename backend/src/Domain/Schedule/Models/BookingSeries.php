<?php

declare(strict_types=1);

namespace Domain\Schedule\Models;

use Domain\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** A recurring booking: the group of occurrences made together (`booking_requests.series_id`). */
final class BookingSeries extends Model
{
    use BelongsToTenant;

    protected $table = 'booking_series';

    protected $fillable = [
        'tenant_id', 'staff_id', 'client_id', 'created_by_user_id', 'periodicity', 'occurrences', 'starts_on',
    ];

    protected function casts(): array
    {
        return [
            'staff_id' => 'integer',
            'client_id' => 'integer',
            'created_by_user_id' => 'integer',
            'occurrences' => 'integer',
        ];
    }
}

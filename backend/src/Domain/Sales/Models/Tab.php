<?php

declare(strict_types=1);

namespace Domain\Sales\Models;

use Domain\Sales\Enums\TabStatus;
use Domain\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A tab (comanda): open sale or appointment check that holds items and payments. */
final class Tab extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'booking_request_id',
        'staff_id',
        'client_name',
        'customer_type',
        'status',
        'date',
        'closed_at',
        'closed_by',
        'discount_in_cents',
        'subtotal_in_cents',
        'tip_in_cents',
        'total_in_cents',
    ];

    protected function casts(): array
    {
        return [
            'booking_request_id' => 'integer',
            'staff_id' => 'integer',
            'status' => TabStatus::class,
            'closed_at' => 'datetime',
            'closed_by' => 'integer',
            'discount_in_cents' => 'integer',
            'subtotal_in_cents' => 'integer',
            'tip_in_cents' => 'integer',
            'total_in_cents' => 'integer',
        ];
    }

    /** @return HasMany<TabItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(TabItem::class);
    }

    /** @return HasMany<TabPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(TabPayment::class);
    }
}

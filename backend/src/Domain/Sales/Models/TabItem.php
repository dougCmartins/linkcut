<?php

declare(strict_types=1);

namespace Domain\Sales\Models;

use Domain\Sales\Enums\TabItemKind;
use Domain\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line on a tab: service, product or tip, with prices frozen at add time. */
final class TabItem extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'tab_id',
        'kind',
        'ref_id',
        'name',
        'quantity',
        'list_price_in_cents',
        'charged_in_cents',
        'is_courtesy',
        'discount_in_cents',
        'tab_discount_share_in_cents',
        'cost_in_cents',
    ];

    protected function casts(): array
    {
        return [
            'tab_id' => 'integer',
            'kind' => TabItemKind::class,
            'ref_id' => 'integer',
            'quantity' => 'integer',
            'list_price_in_cents' => 'integer',
            'charged_in_cents' => 'integer',
            'is_courtesy' => 'boolean',
            'discount_in_cents' => 'integer',
            'tab_discount_share_in_cents' => 'integer',
            'cost_in_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Tab, $this> */
    public function tab(): BelongsTo
    {
        return $this->belongsTo(Tab::class);
    }
}

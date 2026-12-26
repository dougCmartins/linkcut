<?php

declare(strict_types=1);

namespace Domain\Sales\Models;

use Domain\Sales\Enums\CardBrand;
use Domain\Sales\Enums\CardKind;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A recorded payment on a tab (cash, pix or card). Not a gateway charge. */
final class TabPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'tab_id',
        'method',
        'card_brand',
        'card_kind',
        'amount_in_cents',
        'cash_session_id',
    ];

    protected function casts(): array
    {
        return [
            'tab_id' => 'integer',
            'method' => PaymentMethod::class,
            'card_brand' => CardBrand::class,
            'card_kind' => CardKind::class,
            'amount_in_cents' => 'integer',
            'cash_session_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Tab, $this> */
    public function tab(): BelongsTo
    {
        return $this->belongsTo(Tab::class);
    }
}

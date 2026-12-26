<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Domain\Sales\Enums\CardBrand;
use Domain\Sales\Enums\CardKind;
use Domain\Sales\Enums\PaymentMethod;
use Spatie\LaravelData\Data;

final class StoreTabPaymentData extends Data
{
    public function __construct(
        public readonly int $tab_id,
        public readonly PaymentMethod $method,
        public readonly int $amount_in_cents,
        public readonly ?CardBrand $card_brand = null,
        public readonly ?CardKind $card_kind = null,
        public readonly ?int $cash_session_id = null,
    ) {}
}

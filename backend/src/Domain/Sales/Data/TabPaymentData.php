<?php

declare(strict_types=1);

namespace Domain\Sales\Data;

use Domain\Sales\Enums\CardBrand;
use Domain\Sales\Enums\CardKind;
use Domain\Sales\Enums\PaymentMethod;
use Spatie\LaravelData\Data;

final class TabPaymentData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $tab_id,
        public readonly PaymentMethod $method,
        public readonly ?CardBrand $card_brand,
        public readonly ?CardKind $card_kind,
        public readonly int $amount_in_cents,
        public readonly ?int $cash_session_id = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Domain\Sales\Enums\CardBrand;
use Domain\Sales\Enums\CardKind;
use Domain\Sales\Enums\PaymentMethod;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\ProhibitedUnless;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Data;

/**
 * A payment received on a tab: a card (and only it) needs the kind and the brand.
 * No default values here: laravel-data skips the rules of a missing property that has one, "required_if" included.
 */
final class RecordTabPaymentData extends Data
{
    public function __construct(
        #[Required]
        public readonly PaymentMethod $method,
        /** R$ 0,01 … R$ 100.000,00 */
        #[Required, IntegerType, Between(1, 10_000_000)]
        public readonly int $amount_in_cents,
        #[RequiredIf('method', PaymentMethod::Card), ProhibitedUnless('method', PaymentMethod::Card), Nullable]
        public readonly ?CardKind $card_kind,
        #[RequiredIf('method', PaymentMethod::Card), ProhibitedUnless('method', PaymentMethod::Card), Nullable]
        public readonly ?CardBrand $card_brand,
    ) {}
}

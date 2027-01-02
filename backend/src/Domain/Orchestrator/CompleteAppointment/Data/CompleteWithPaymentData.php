<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CompleteAppointment\Data;

use Domain\Sales\Enums\CardBrand;
use Domain\Sales\Enums\CardKind;
use Domain\Sales\Enums\PaymentMethod;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\ProhibitedUnless;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Data;

/**
 * How the client paid on "Concluir com pagamento": a card (and only it) needs the kind and the brand, the same rules
 * the tab route applies (Sales\Actions\StoreTabPayment), answered as 422 here. No amount: the API charges what is
 * still owed on the tab (AC53).
 * No default values here: laravel-data skips the rules of a missing property that has one, "required_if" included.
 */
final class CompleteWithPaymentData extends Data
{
    public function __construct(
        #[Required]
        public readonly PaymentMethod $method,
        #[RequiredIf('method', PaymentMethod::Card), ProhibitedUnless('method', PaymentMethod::Card), Nullable]
        public readonly ?CardKind $card_kind,
        #[RequiredIf('method', PaymentMethod::Card), ProhibitedUnless('method', PaymentMethod::Card), Nullable]
        public readonly ?CardBrand $card_brand,
    ) {}
}

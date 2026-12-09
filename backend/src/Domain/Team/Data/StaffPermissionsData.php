<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Domain\Team\Enums\CommissionView;
use Spatie\LaravelData\Attributes\Validation\BooleanType;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Data;

final class StaffPermissionsData extends Data
{
    public function __construct(
        #[BooleanType]
        public readonly bool $see_prices = false,
        #[BooleanType]
        public readonly bool $see_own_commission = false,
        #[BooleanType]
        public readonly bool $see_unit_agenda = false,
        /** none | final | full (owner, 30/11). Without it, "see_own_commission" means "final". */
        #[Nullable, In(['none', 'final', 'full'])]
        public readonly ?string $commission_view = null,
        /** null keeps the stored value (older callers do not send it). */
        #[Nullable, BooleanType]
        public readonly ?bool $manage_own_blocks = null,
    ) {}

    /** The choice, from `commission_view` or, for older callers, from `see_own_commission`. */
    public function commissionView(): CommissionView
    {
        return $this->commission_view !== null
            ? CommissionView::from($this->commission_view)
            : ($this->see_own_commission ? CommissionView::Final : CommissionView::None);
    }
}

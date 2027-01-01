<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Spatie\LaravelData\Data;

/**
 * The discount of the whole tab, given either in cents or as a percent of the subtotal (AC38). Exactly one of the two
 * comes in the body; the tab comes from the route.
 */
final class ApplyTabDiscountData extends Data
{
    public function __construct(
        public readonly ?int $discount_in_cents = null,
        public readonly ?int $percent = null,
    ) {}

    /**
     * A percent out of 1 to 100, or a discount bigger than the subtotal, is refused by Sales with INVALID_DISCOUNT:
     * the range of the money is decided in one place only.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'discount_in_cents' => ['nullable', 'integer', 'required_without:percent', 'prohibits:percent'],
            'percent' => ['nullable', 'integer', 'required_without:discount_in_cents', 'prohibits:discount_in_cents'],
        ];
    }
}

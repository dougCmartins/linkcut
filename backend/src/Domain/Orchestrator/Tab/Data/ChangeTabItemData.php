<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Spatie\LaravelData\Data;

/**
 * One pricing change on one item of a tab: courtesy, item discount or item value (AC35 to AC37). Exactly one of the
 * three comes in the body: they are three ways of saying what the line is worth, so they would overwrite each other
 * (Sales\Actions\ChangeTabItem). The tab and the item come from the route.
 */
final class ChangeTabItemData extends Data
{
    private const FIELDS = ['is_courtesy', 'discount_in_cents', 'charged_in_cents'];

    public function __construct(
        public readonly ?bool $is_courtesy = null,
        public readonly ?int $discount_in_cents = null,
        public readonly ?int $charged_in_cents = null,
    ) {}

    /**
     * The range of a value or of a discount is not decided here: Sales refuses it with INVALID_DISCOUNT, the same
     * code whether the change comes from the route or from another Action.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        $rules = [];
        foreach (self::FIELDS as $field) {
            $others = implode(',', array_values(array_diff(self::FIELDS, [$field])));
            $rules[$field] = [
                'nullable',
                $field === 'is_courtesy' ? 'boolean' : 'integer',
                "required_without_all:{$others}",
                "prohibits:{$others}",
            ];
        }

        return $rules;
    }
}

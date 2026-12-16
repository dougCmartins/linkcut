<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

final class UpdateServiceStaffData extends Data
{
    /** @param list<int> $staff_ids */
    public function __construct(
        #[Required, ArrayType, Min(1)]
        public readonly array $staff_ids,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'staff_ids.*' => ['integer', 'min:1', 'distinct'],
        ];
    }
}

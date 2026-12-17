<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Data;

use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

/** GET /schedule/free-times?staff_id=&date=&service_ids[]= */
final class PanelFreeTimesQueryData extends Data
{
    public function __construct(
        #[Required, IntegerType, Min(1)]
        public readonly int $staff_id,
        #[Required, DateFormat('Y-m-d')]
        public readonly string $date,
        /** @var list<int> */
        #[Required, ArrayType, Min(1), Max(5)]
        public readonly array $service_ids,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['service_ids.*' => ['integer', 'min:1', 'distinct']];
    }
}

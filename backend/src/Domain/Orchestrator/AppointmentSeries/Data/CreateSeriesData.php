<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Data;

use Domain\Settings\Support\WhatsappNumberRule;
use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Rule;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/** POST /schedule/appointments/series: the same booking repeated every week or every two weeks, starting on `date`. */
final class CreateSeriesData extends Data
{
    public const WEEKLY = 'weekly';

    public const BIWEEKLY = 'biweekly';

    public function __construct(
        #[Required, IntegerType, Min(1)]
        public readonly int $staff_id,
        /** @var list<int> one or more services, done one after the other (times and prices add up) */
        #[Required, ArrayType, Min(1), Max(5)]
        public readonly array $service_ids,
        /** The first occurrence. */
        #[Required, DateFormat('Y-m-d')]
        public readonly string $date,
        #[Required, DateFormat('H:i')]
        public readonly string $time,
        #[Required, StringType, Min(2), Max(60)]
        public readonly string $client_name,
        #[Required, StringType, Rule(new WhatsappNumberRule)]
        public readonly string $client_whatsapp,
        #[Required, In([self::WEEKLY, self::BIWEEKLY])]
        public readonly string $periodicity,
        /** How many bookings, the first one included (D3 = A). */
        #[Required, IntegerType, Between(2, 12)]
        public readonly int $occurrences,
        #[Nullable, StringType, Email, Max(120)]
        public readonly ?string $client_email = null,
        #[Nullable, StringType, Max(300)]
        public readonly ?string $client_notes = null,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'service_ids.*' => ['integer', 'min:1', 'distinct'],
            // A fit-in series is out of the MVP (AC38): refused instead of silently ignored.
            'fit_in' => ['sometimes', 'declined'],
        ];
    }

    /** Days between two occurrences. */
    public function stepDays(): int
    {
        return $this->periodicity === self::BIWEEKLY ? 14 : 7;
    }
}

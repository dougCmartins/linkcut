<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Data;

use Domain\Settings\Support\WhatsappNumberRule;
use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\BooleanType;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Rule;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/** POST /schedule/appointments: the owner (or a barber on their own agenda) books a client at the panel. */
final class CreateAppointmentData extends Data
{
    public function __construct(
        #[Required, IntegerType, Min(1)]
        public readonly int $staff_id,
        /** @var list<int> one or more services, done one after the other (times and prices add up) */
        #[Required, ArrayType, Min(1), Max(5)]
        public readonly array $service_ids,
        #[Required, DateFormat('Y-m-d')]
        public readonly string $date,
        #[Required, DateFormat('H:i')]
        public readonly string $time,
        #[Required, StringType, Min(2), Max(60)]
        public readonly string $client_name,
        #[Required, StringType, Rule(new WhatsappNumberRule)]
        public readonly string $client_whatsapp,
        /** Optional: with it the booking is linked to the global client (reminder, client area); without it only name and WhatsApp are kept. */
        #[Nullable, StringType, Email, Max(120)]
        public readonly ?string $client_email = null,
        #[Nullable, StringType, Max(300)]
        public readonly ?string $client_notes = null,
        /** Accepted so the contract is stable; the fit-in branch is not built yet (T4), so it changes nothing here. */
        #[BooleanType]
        public readonly bool $fit_in = false,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['service_ids.*' => ['integer', 'min:1', 'distinct']];
    }
}

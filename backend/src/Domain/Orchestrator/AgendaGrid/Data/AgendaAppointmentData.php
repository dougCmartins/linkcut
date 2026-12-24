<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Data;

use Domain\Schedule\Enums\BookingStatus;
use Spatie\LaravelData\Data;

/**
 * A booking on the grid. Never carries money (no price, no cost): field names must stay clear of the words that
 * RedactMoneyForStaff treats as money. `client_whatsapp` is null where the user may not see the contact.
 */
final class AgendaAppointmentData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $staff_id,
        public readonly string $client_name,
        public readonly ?string $client_whatsapp,
        public readonly string $service_name,
        public readonly string $starts_at,
        public readonly string $ends_at,
        public readonly BookingStatus $status,
        public readonly bool $can_cancel,
        public readonly bool $can_answer,
        public readonly bool $is_fit_in,
        public readonly ?int $series_id,
    ) {}
}

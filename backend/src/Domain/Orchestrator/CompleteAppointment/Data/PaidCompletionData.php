<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CompleteAppointment\Data;

use Domain\Schedule\Data\BookingRequestData;
use Spatie\LaravelData\Data;

/**
 * What "Concluir com pagamento" answers: the three fields of CompletedAppointmentData, plus the tab it closed and the
 * payment it recorded (null when there was nothing left to pay).
 */
final class PaidCompletionData extends Data
{
    public function __construct(
        public readonly BookingRequestData $request,
        public readonly int $price_in_cents,
        public readonly int $cost_in_cents,
        public readonly int $tab_id,
        public readonly ?int $payment_id,
    ) {}
}

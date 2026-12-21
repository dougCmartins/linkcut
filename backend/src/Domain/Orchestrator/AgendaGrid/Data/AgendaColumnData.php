<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AgendaGrid\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

/** One barber on the grid day. Hours are "H:i", all null when the column is closed. */
final class AgendaColumnData extends Data
{
    /**
     * @param  DataCollection<int, AgendaAppointmentData>  $appointments
     * @param  DataCollection<int, AgendaBlockData>  $blocks
     */
    public function __construct(
        public readonly int $staff_id,
        public readonly string $staff_name,
        public readonly bool $is_open,
        public readonly ?string $opens_at,
        public readonly ?string $closes_at,
        public readonly ?string $break_starts_at,
        public readonly ?string $break_ends_at,
        public readonly bool $can_block,
        #[DataCollectionOf(AgendaAppointmentData::class)]
        public readonly DataCollection $appointments,
        #[DataCollectionOf(AgendaBlockData::class)]
        public readonly DataCollection $blocks,
    ) {}
}

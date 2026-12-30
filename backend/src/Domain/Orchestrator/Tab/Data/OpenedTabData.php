<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Data;

use Domain\Sales\Data\TabData;
use Spatie\LaravelData\Data;

/** The tab of an appointment and whether this call created it. */
final class OpenedTabData extends Data
{
    public function __construct(
        public readonly TabData $tab,
        /** The appointment already had this tab: nothing was written. */
        public readonly bool $already_existed,
    ) {}
}

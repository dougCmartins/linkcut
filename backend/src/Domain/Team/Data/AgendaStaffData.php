<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Data;

/** A column candidate of the agenda grid; `works_on_day` is false for who only appears because of a booking. */
final class AgendaStaffData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?int $user_id,
        public readonly bool $works_on_day,
    ) {}
}

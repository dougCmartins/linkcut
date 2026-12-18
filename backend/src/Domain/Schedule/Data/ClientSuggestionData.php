<?php

declare(strict_types=1);

namespace Domain\Schedule\Data;

use Spatie\LaravelData\Data;

/** A previous client of the unit, as suggested when booking at the panel. Contact only: no price, notes or client id. */
final class ClientSuggestionData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $whatsapp,
        public readonly string $email,
    ) {}
}

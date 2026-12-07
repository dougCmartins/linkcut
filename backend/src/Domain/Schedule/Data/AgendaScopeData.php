<?php

declare(strict_types=1);

namespace Domain\Schedule\Data;

use Spatie\LaravelData\Data;

/** Which bookings a reader may see: the whole unit, one professional, or nothing. */
final class AgendaScopeData extends Data
{
    private function __construct(
        public readonly bool $whole_unit,
        public readonly ?int $staff_id,
    ) {}

    public static function wholeUnit(): self
    {
        return new self(whole_unit: true, staff_id: null);
    }

    public static function ofStaff(int $staffId): self
    {
        return new self(whole_unit: false, staff_id: $staffId);
    }

    public static function none(): self
    {
        return new self(whole_unit: false, staff_id: null);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Cashier\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The cursor is one the cashier lists hand out as `next_cursor`: a date, an id, and always forward. Laravel fails on a
 * cursor without those keys and silently restarts from the first slice on one it cannot decode.
 */
final class SliceCursor implements ValidationRule
{
    /** @param string $dateColumn the date the list is ordered by, before the id */
    public function __construct(private readonly string $dateColumn) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        // Same decoding as Illuminate\Pagination\Cursor::fromEncoded.
        $cursor = json_decode(base64_decode(strtr($value, '-_', '+/')), true);
        $date = is_array($cursor) ? ($cursor[$this->dateColumn] ?? null) : null;

        if (! is_string($date)
            || ! $this->isDate($date)
            || ! is_int($cursor['id'] ?? null)
            || ($cursor['_pointsToNextItems'] ?? null) !== true) {
            $fail('invalid_cursor');
        }
    }

    /** A real day; checked without the date parsers, which roll "2026-02-30" over to March and throw on a null byte. */
    private function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}

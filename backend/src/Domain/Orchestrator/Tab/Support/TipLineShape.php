<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Support;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The shape of a tip line: it points at no catalog item and brings the amount it is worth (AC39). Both halves hang on
 * the kind, which is what chooses the shape, so they are reported there. A rule class, not a closure: the envelope
 * only keeps the code of rules of our own (bootstrap/app.php, render of ValidationException).
 */
final class TipLineShape implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @param array<string, mixed> $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (($this->data['ref_id'] ?? null) !== null) {
            $fail('tip_has_no_catalog_item');
        }
        if (($this->data['amount_in_cents'] ?? null) === null) {
            $fail('tip_needs_an_amount');
        }
    }
}

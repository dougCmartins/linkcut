<?php

declare(strict_types=1);

namespace Domain\Team\Exceptions;

use DomainException;

final class HourOverrideOverlapException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This period overlaps another hours override of the same staff.');
    }

    public function getErrorCode(): string
    {
        return 'HOUR_OVERRIDE_OVERLAP';
    }

    public function getHttpStatus(): int
    {
        return 422;
    }
}

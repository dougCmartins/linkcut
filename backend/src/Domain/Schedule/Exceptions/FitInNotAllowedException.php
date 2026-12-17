<?php

declare(strict_types=1);

namespace Domain\Schedule\Exceptions;

use DomainException;

final class FitInNotAllowedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Only the owner can add a fit-in appointment.');
    }

    public function getErrorCode(): string
    {
        return 'FIT_IN_NOT_ALLOWED';
    }

    public function getHttpStatus(): int
    {
        return 403;
    }
}

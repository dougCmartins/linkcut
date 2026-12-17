<?php

declare(strict_types=1);

namespace Domain\Schedule\Exceptions;

use DomainException;

final class DateInThePastException extends DomainException
{
    public function __construct()
    {
        parent::__construct('You cannot book a date in the past.');
    }

    public function getErrorCode(): string
    {
        return 'DATE_IN_THE_PAST';
    }

    public function getHttpStatus(): int
    {
        return 422;
    }
}

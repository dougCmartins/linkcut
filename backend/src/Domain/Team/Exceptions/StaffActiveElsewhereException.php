<?php

declare(strict_types=1);

namespace Domain\Team\Exceptions;

use DomainException;

/** The person already has an active row at another unit: restoring here would put them on two units at once (docs/decisoes/0003). */
final class StaffActiveElsewhereException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This person is already active at another unit.');
    }

    public function getErrorCode(): string
    {
        return 'STAFF_ACTIVE_ELSEWHERE';
    }

    public function getHttpStatus(): int
    {
        return 409;
    }
}

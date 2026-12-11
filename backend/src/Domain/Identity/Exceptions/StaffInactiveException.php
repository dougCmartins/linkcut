<?php

declare(strict_types=1);

namespace Domain\Identity\Exceptions;

use DomainException;

/** The barber was removed or deactivated in the unit: no access until restored. */
final class StaffInactiveException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Your access to this barbershop was removed.');
    }

    public function getErrorCode(): string
    {
        return 'STAFF_INACTIVE';
    }

    public function getHttpStatus(): int
    {
        return 403;
    }
}

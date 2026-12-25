<?php

declare(strict_types=1);

namespace Domain\Cashier\Exceptions;

use DomainException;

final class CashMovementNotFoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Cash movement not found.');
    }

    public function getErrorCode(): string
    {
        return 'CASH_MOVEMENT_NOT_FOUND';
    }

    public function getHttpStatus(): int
    {
        return 404;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Cashier\Exceptions;

use DomainException;

final class CashSessionAlreadyOpenException extends DomainException
{
    public function __construct()
    {
        parent::__construct('A cash session is already open.');
    }

    public function getErrorCode(): string
    {
        return 'CASH_SESSION_ALREADY_OPEN';
    }

    public function getHttpStatus(): int
    {
        return 409;
    }
}

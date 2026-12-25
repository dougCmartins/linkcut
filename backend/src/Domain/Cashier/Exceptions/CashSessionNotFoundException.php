<?php

declare(strict_types=1);

namespace Domain\Cashier\Exceptions;

use DomainException;

final class CashSessionNotFoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Cash session not found.');
    }

    public function getErrorCode(): string
    {
        return 'CASH_SESSION_NOT_FOUND';
    }

    public function getHttpStatus(): int
    {
        return 404;
    }
}

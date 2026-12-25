<?php

declare(strict_types=1);

namespace Domain\Cashier\Exceptions;

use DomainException;

final class CashSessionNotOpenException extends DomainException
{
    public function __construct()
    {
        parent::__construct('There is no open cash session.');
    }

    public function getErrorCode(): string
    {
        return 'CASH_SESSION_NOT_OPEN';
    }

    public function getHttpStatus(): int
    {
        return 409;
    }
}

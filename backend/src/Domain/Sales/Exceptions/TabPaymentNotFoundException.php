<?php

declare(strict_types=1);

namespace Domain\Sales\Exceptions;

use DomainException;

final class TabPaymentNotFoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Tab payment not found.');
    }

    public function getErrorCode(): string
    {
        return 'TAB_PAYMENT_NOT_FOUND';
    }

    public function getHttpStatus(): int
    {
        return 404;
    }
}

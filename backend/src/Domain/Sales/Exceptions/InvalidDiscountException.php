<?php

declare(strict_types=1);

namespace Domain\Sales\Exceptions;

use DomainException;

final class InvalidDiscountException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Discount or value is out of range.');
    }

    public function getErrorCode(): string
    {
        return 'INVALID_DISCOUNT';
    }

    public function getHttpStatus(): int
    {
        return 422;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Sales\Exceptions;

use DomainException;

final class TabEmptyException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Tab has no items.');
    }

    public function getErrorCode(): string
    {
        return 'TAB_EMPTY';
    }

    public function getHttpStatus(): int
    {
        return 422;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Sales\Exceptions;

use DomainException;

final class TabClosedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Tab is closed.');
    }

    public function getErrorCode(): string
    {
        return 'TAB_CLOSED';
    }

    public function getHttpStatus(): int
    {
        return 409;
    }
}

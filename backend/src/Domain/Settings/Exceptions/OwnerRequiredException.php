<?php

declare(strict_types=1);

namespace Domain\Settings\Exceptions;

use DomainException;

final class OwnerRequiredException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Only the account owner can change this.');
    }

    public function getErrorCode(): string
    {
        return 'OWNER_REQUIRED';
    }

    public function getHttpStatus(): int
    {
        return 403;
    }
}

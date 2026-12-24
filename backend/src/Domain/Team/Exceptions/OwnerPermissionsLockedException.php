<?php

declare(strict_types=1);

namespace Domain\Team\Exceptions;

use DomainException;

/** The account owner has full access: limits exist only on the other barbers' records. */
final class OwnerPermissionsLockedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('The account owner always has full access.');
    }

    public function getErrorCode(): string
    {
        return 'OWNER_PERMISSIONS_LOCKED';
    }

    public function getHttpStatus(): int
    {
        return 422;
    }
}

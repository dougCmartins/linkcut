<?php

declare(strict_types=1);

namespace Domain\Orchestrator\BarbershopAccount\Exceptions;

use DomainException;

/** Deleting one unit of a brand with other units would take the owner's login with it. */
final class OrganizationHasOtherUnitsException extends DomainException
{
    public function __construct()
    {
        parent::__construct('The brand has other units; this account cannot be deleted from one unit.');
    }

    public function getErrorCode(): string
    {
        return 'ORGANIZATION_HAS_OTHER_UNITS';
    }

    public function getHttpStatus(): int
    {
        return 409;
    }
}

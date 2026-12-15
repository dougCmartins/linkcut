<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Exceptions;

use DomainException;

final class OwnershipTransferExpiredException extends DomainException
{
    public function __construct()
    {
        parent::__construct('The ownership transfer expired.');
    }

    public function getErrorCode(): string
    {
        return 'OWNERSHIP_TRANSFER_EXPIRED';
    }

    public function getHttpStatus(): int
    {
        return 422;
    }
}

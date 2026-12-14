<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Exceptions;

use DomainException;

final class OwnershipTransferNotFoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Ownership transfer not found.');
    }

    public function getErrorCode(): string
    {
        return 'OWNERSHIP_TRANSFER_NOT_FOUND';
    }

    public function getHttpStatus(): int
    {
        return 404;
    }
}

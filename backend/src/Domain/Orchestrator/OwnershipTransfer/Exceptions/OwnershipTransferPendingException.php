<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Exceptions;

use DomainException;

final class OwnershipTransferPendingException extends DomainException
{
    public function __construct()
    {
        parent::__construct('There is already a pending ownership transfer.');
    }

    public function getErrorCode(): string
    {
        return 'OWNERSHIP_TRANSFER_PENDING';
    }

    public function getHttpStatus(): int
    {
        return 409;
    }
}

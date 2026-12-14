<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Exceptions;

use DomainException;

final class OwnershipTransferInvalidTargetException extends DomainException
{
    public function __construct()
    {
        parent::__construct('The chosen person cannot become the account owner.');
    }

    public function getErrorCode(): string
    {
        return 'OWNERSHIP_TRANSFER_INVALID_TARGET';
    }

    public function getHttpStatus(): int
    {
        return 422;
    }
}

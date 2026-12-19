<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Exceptions;

use DomainException;

final class ServiceNotFoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Service not found.');
    }

    public function getErrorCode(): string
    {
        return 'SERVICE_NOT_FOUND';
    }

    public function getHttpStatus(): int
    {
        return 404;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Schedule\Exceptions;

use DomainException;

final class SeriesNotFoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Series not found.');
    }

    public function getErrorCode(): string
    {
        return 'SERIES_NOT_FOUND';
    }

    public function getHttpStatus(): int
    {
        return 404;
    }
}

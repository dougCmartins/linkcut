<?php

declare(strict_types=1);

namespace Domain\Cashier\Exceptions;

use DomainException;

final class CashSessionClosedException extends DomainException
{
    public function __construct(private readonly int $cashSessionId, private readonly string $businessDate)
    {
        parent::__construct('Cash session is closed.');
    }

    public function getErrorCode(): string
    {
        return 'CASH_SESSION_CLOSED';
    }

    public function getHttpStatus(): int
    {
        return 409;
    }

    /** @return array{cash_session_id: int, business_date: string} */
    public function getErrorData(): array
    {
        return ['cash_session_id' => $this->cashSessionId, 'business_date' => $this->businessDate];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Cashier\Enums;

enum CashSessionStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
}

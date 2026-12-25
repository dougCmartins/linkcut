<?php

declare(strict_types=1);

namespace Domain\Cashier\Enums;

enum CashMovementKind: string
{
    case Supply = 'supply';
    case Withdrawal = 'withdrawal';
    case Expense = 'expense';
    case Advance = 'advance';
}

<?php

declare(strict_types=1);

namespace Domain\Sales\Enums;

enum CardKind: string
{
    case Credit = 'credit';
    case Debit = 'debit';
}

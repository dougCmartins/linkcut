<?php

declare(strict_types=1);

namespace Domain\Sales\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Pix = 'pix';
    case Card = 'card';
}

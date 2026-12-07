<?php

declare(strict_types=1);

namespace Domain\Sales\Enums;

enum TabItemKind: string
{
    case Service = 'service';
    case Product = 'product';
    case Tip = 'tip';
}

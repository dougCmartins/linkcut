<?php

declare(strict_types=1);

namespace Domain\Sales\Enums;

enum TabStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
}

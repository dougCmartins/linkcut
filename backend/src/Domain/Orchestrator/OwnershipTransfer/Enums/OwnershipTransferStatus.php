<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Enums;

enum OwnershipTransferStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Canceled = 'canceled';
    case Expired = 'expired';
}

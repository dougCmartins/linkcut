<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Models;

use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Illuminate\Database\Eloquent\Model;

/** A request to hand the account owner role to another barber of the organization (not tenant-scoped: it spans units). */
final class OwnershipTransfer extends Model
{
    protected $fillable = [
        'organization_id',
        'from_user_id',
        'to_user_id',
        'status',
        'pending_organization_id',
        'expires_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OwnershipTransferStatus::class,
            'expires_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }
}

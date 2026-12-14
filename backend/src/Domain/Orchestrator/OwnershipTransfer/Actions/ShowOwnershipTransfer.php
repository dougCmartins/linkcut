<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\OwnershipTransfer\Data\OwnershipTransferStateData;
use Domain\Orchestrator\OwnershipTransfer\Enums\OwnershipTransferStatus;
use Domain\Orchestrator\OwnershipTransfer\Models\OwnershipTransfer;
use Domain\Tenant\Exceptions\TenantNotResolvedException;
use Illuminate\Support\Facades\Auth;

/** The owner sees the pending request and who can receive the account; the target barber sees the request aimed at them. */
final class ShowOwnershipTransfer
{
    public function __construct(
        private readonly ExpireStaleOwnershipTransfers $expireStale,
        private readonly ListOwnershipCandidates $listCandidates,
        private readonly MapOwnershipTransfer $map,
    ) {}

    public function handle(): OwnershipTransferStateData
    {
        /** @var User $user */
        $user = Auth::user();
        $organizationId = $user->organization_id;
        if (! $organizationId) {
            throw new TenantNotResolvedException;
        }
        $this->expireStale->handle($organizationId);

        $pendingQuery = OwnershipTransfer::query()
            ->where('organization_id', $organizationId)
            ->where('status', OwnershipTransferStatus::Pending->value);

        if ($user->role === UserRole::Owner) {
            $pending = $pendingQuery->first();

            return new OwnershipTransferStateData(
                pending: $pending ? $this->map->handle($pending) : null,
                candidates: $this->listCandidates->handle($organizationId),
                incoming: null,
            );
        }

        $incoming = $pendingQuery->where('to_user_id', $user->id)->first();

        return new OwnershipTransferStateData(
            pending: null,
            candidates: [],
            incoming: $incoming ? $this->map->handle($incoming) : null,
        );
    }
}

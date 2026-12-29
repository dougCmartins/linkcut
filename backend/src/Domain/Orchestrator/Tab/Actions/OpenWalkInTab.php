<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Data\OpenWalkInTabData;
use Domain\Sales\Actions\CreateTab;
use Domain\Sales\Data\CreateTabData;
use Domain\Sales\Data\TabData;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\Auth;

/** Owner only (D10): opens a tab without an appointment, dated today in the unit timezone. */
final class OpenWalkInTab
{
    public function __construct(
        private readonly FindStaffById $findStaff,
        private readonly CreateTab $createTab,
        private readonly TenantClock $clock,
    ) {}

    public function handle(OpenWalkInTabData $data): TabData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        $today = $this->clock->today()->toDateString();
        if ($data->staff_id !== null) {
            // Tenant-scoped; a borrowed barber whose loan has ended is "not found" (docs/decisoes/0003).
            $this->findStaff->handle(new StaffIdData(id: $data->staff_id), bookableOn: $today);
        }
        $clientName = trim((string) $data->client_name);

        return $this->createTab->handle(new CreateTabData(
            date: $today,
            staff_id: $data->staff_id,
            client_name: $clientName === '' ? null : $clientName,
        ));
    }
}

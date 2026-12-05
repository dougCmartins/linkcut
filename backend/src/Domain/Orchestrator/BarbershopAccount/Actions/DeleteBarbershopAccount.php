<?php

declare(strict_types=1);

namespace Domain\Orchestrator\BarbershopAccount\Actions;

use Domain\Identity\Actions\DeleteTenantUsers;
use Domain\Identity\Actions\EnsureUserPassword;
use Domain\Identity\Data\UserPasswordConfirmationData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\BarbershopAccount\Data\DeleteBarbershopData;
use Domain\Orchestrator\BarbershopAccount\Exceptions\OrganizationHasOtherUnitsException;
use Domain\Settings\Actions\DeleteTenantImageFiles;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Tenant\Actions\DeleteOrganization;
use Domain\Tenant\Actions\DeleteTenant;
use Domain\Tenant\Actions\ShowCurrentTenant;
use Domain\Tenant\Actions\ShowTenantOrganization;
use Domain\Tenant\Data\TenantIdData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * "Excluir barbearia" (LGPD): after the password and the link typed again, everything of the barbershop goes away:
 * barbers and their sessions, settings, images (files too), bookings, finance and push subscriptions. Clients'
 * accounts stay (they belong to the clients); their bookings at this barbershop go with it. Team, invites,
 * commissions and the brand go too. Owner only, and only while the brand has this unit alone: deleting one unit
 * of a brand would take the owner's login (and every other unit's closings) with it. Cannot be undone.
 */
final class DeleteBarbershopAccount
{
    public function __construct(
        private readonly EnsureUserPassword $ensurePassword,
        private readonly ShowCurrentTenant $showTenant,
        private readonly DeleteTenantUsers $deleteUsers,
        private readonly DeleteTenant $deleteTenant,
        private readonly DeleteTenantImageFiles $deleteImageFiles,
        private readonly ShowTenantOrganization $showOrganization,
        private readonly DeleteOrganization $deleteOrganization,
    ) {}

    public function handle(DeleteBarbershopData $data): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }
        $this->ensurePassword->handle(new UserPasswordConfirmationData(password: $data->password));
        $tenant = $this->showTenant->handle();
        if (mb_strtolower(trim($data->slug_confirmation)) !== $tenant->slug) {
            throw ValidationException::withMessages(['slug_confirmation' => 'same']);
        }
        $tenantId = new TenantIdData(tenant_id: $tenant->id);
        $organization = $this->showOrganization->handle($tenantId);
        if (count($organization->units) > 1) {
            throw new OrganizationHasOtherUnitsException;
        }

        DB::transaction(function () use ($tenantId, $organization): void {
            $this->deleteUsers->handle($tenantId);
            $this->deleteTenant->handle($tenantId);
            $this->deleteOrganization->handle($organization->organization->id);
        });
        // Files after the commit: if the database part failed, nothing is lost.
        $this->deleteImageFiles->handle($tenantId);
        Log::channel('security')->warning('barbershop_deleted', ['tenant_id' => $tenant->id]);
    }
}

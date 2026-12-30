<?php

declare(strict_types=1);

namespace Domain\Orchestrator\BarbershopAccount\Actions;

use Domain\Cashier\Actions\ListAllCashSessions;
use Domain\Catalog\Actions\ListProducts;
use Domain\Finance\Actions\ListAllCommissionEntries;
use Domain\Finance\Actions\ListCommissionAdjustments;
use Domain\Finance\Actions\ListCommissionClosings;
use Domain\Finance\Actions\ListCommissionRules;
use Domain\Finance\Actions\ListFinanceRecords;
use Domain\Identity\Actions\ShowAuthenticatedUser;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Review\Actions\ListBarberReviews;
use Domain\Sales\Actions\ListAllTabs;
use Domain\Schedule\Actions\ListAllBookings;
use Domain\Settings\Actions\ShowSettings;
use Domain\Team\Actions\ListStaff;
use Domain\Team\Actions\ListStaffInvites;
use Domain\Team\Actions\ListUnitStaffMoves;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Tenant\Actions\ShowCurrentTenant;
use Domain\Tenant\Actions\ShowTenantOrganization;
use Domain\Tenant\Data\TenantIdData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * "Baixar meus dados" (LGPD portability): everything of the barbershop in one JSON file: account, settings,
 * every booking and every finance record, the team (barbers, permissions and invites), commissions (rules,
 * adjustments, entries and closings), the tabs with their items and payments, the cash sessions with their movements,
 * the barbers' moves between units and the brand with its units. Images are listed by their address.
 * Owner only: the file carries every client's data and every barber's earnings.
 */
final class ExportBarbershopData
{
    public function __construct(
        private readonly ShowCurrentTenant $showTenant,
        private readonly ShowAuthenticatedUser $showUser,
        private readonly ShowSettings $showSettings,
        private readonly ListAllBookings $listBookings,
        private readonly ListFinanceRecords $listFinance,
        private readonly ListBarberReviews $listReviews,
        private readonly ListProducts $listProducts,
        private readonly ListStaff $listStaff,
        private readonly ListStaffInvites $listInvites,
        private readonly ListCommissionRules $listCommissionRules,
        private readonly ListCommissionAdjustments $listCommissionAdjustments,
        private readonly ListAllCommissionEntries $listCommissionEntries,
        private readonly ListCommissionClosings $listCommissionClosings,
        private readonly ListAllTabs $listTabs,
        private readonly ListAllCashSessions $listCashSessions,
        private readonly ShowTenantOrganization $showOrganization,
        private readonly ListUnitStaffMoves $listMoves,
    ) {}

    /** @return array<string, mixed> */
    public function handle(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        $tenant = $this->showTenant->handle();
        Log::info('barbershop_data_exported', ['tenant_id' => $tenant->id]);

        return [
            'exported_at' => now()->toIso8601String(),
            'barbershop' => $tenant->toArray(),
            'account' => $this->showUser->handle()->toArray(),
            'settings' => $this->showSettings->handle()->toArray(),
            'bookings' => $this->listBookings->handle()->toArray(),
            'finance' => $this->listFinance->handle()->toArray(),
            'reviews' => $this->listReviews->handle()->toArray(),
            'products' => $this->listProducts->handle()->toArray(),
            // The team of the unit (LGPD, docs/decisoes/0001): barbers and what each one may see.
            'team' => $this->listStaff->handle()->toArray(),
            'team_invites' => array_map(fn ($i) => $i->toArray(), $this->listInvites->handle()),
            'commission' => [
                'rules' => array_map(fn ($r) => $r->toArray(), $this->listCommissionRules->handle()),
                'adjustments' => array_map(fn ($a) => $a->toArray(), $this->listCommissionAdjustments->handle()),
                'entries' => array_map(fn ($e) => $e->toArray(), $this->listCommissionEntries->handle()),
                'closings' => array_map(fn ($c) => $c->toArray(), $this->listCommissionClosings->handle()),
            ],
            // Every tab with its items and payments (docs/decisoes/0012).
            'sales' => array_map(fn ($tab) => $tab->toArray(), $this->listTabs->handle()),
            // Every cash session with its movements (docs/decisoes/0015).
            'cashier' => array_map(fn ($session) => $session->toArray(), $this->listCashSessions->handle()),
            // Transfers and loans in or out of this unit (docs/decisoes/0003).
            'team_moves' => array_map(fn ($move) => $move->toArray(), $this->listMoves->handle()),
            'organization' => $this->showOrganization->handle(new TenantIdData(tenant_id: $tenant->id))->toArray(),
        ];
    }
}

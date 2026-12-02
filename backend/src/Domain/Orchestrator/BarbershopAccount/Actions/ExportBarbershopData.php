<?php

declare(strict_types=1);

namespace Domain\Orchestrator\BarbershopAccount\Actions;

use Domain\Catalog\Actions\ListProducts;
use Domain\Finance\Actions\ListAllCommissionRecords;
use Domain\Finance\Actions\ListFinanceRecords;
use Domain\Identity\Actions\ShowAuthenticatedUser;
use Domain\Identity\Enums\UserRole;
use Domain\Orchestrator\Organization\Actions\ShowOrganization;
use Domain\Review\Actions\ListBarberReviews;
use Domain\Schedule\Actions\ListAllBookings;
use Domain\Settings\Actions\ShowSettings;
use Domain\Team\Actions\ListStaff;
use Domain\Team\Actions\ListUnitStaffMoves;
use Domain\Team\Exceptions\OwnerRequiredException;
use Domain\Tenant\Actions\ShowCurrentTenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * "Baixar meus dados" (LGPD portability): everything of the barbershop in one JSON file: account, settings,
 * every booking and every finance record, the brand, the team (barbers, pending invites flagged, and their permissions), the commissions and the barbers' moves between units. Images are listed by their address (the files stay on the page).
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
        private readonly ListUnitStaffMoves $listMoves,
        private readonly ListAllCommissionRecords $listCommission,
        private readonly ShowOrganization $showOrganization,
    ) {}

    /** @return array<string, mixed> */
    public function handle(): array
    {
        // Only the owner: a barber of the team would take every client's data with them.
        if (Auth::user()?->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }
        $tenant = $this->showTenant->handle();
        Log::info('barbershop_data_exported', ['tenant_id' => $tenant->id]);

        return [
            'exported_at' => now()->toIso8601String(),
            'barbershop' => $tenant->toArray(),
            // The brand this unit belongs to, with its units (docs/decisoes/0001, LGPD note).
            'organization' => $this->showOrganization->handle()->toArray(),
            'account' => $this->showUser->handle()->toArray(),
            'settings' => $this->showSettings->handle()->toArray(),
            'bookings' => $this->listBookings->handle()->toArray(),
            'finance' => $this->listFinance->handle()->toArray(),
            'reviews' => $this->listReviews->handle()->toArray(),
            'products' => $this->listProducts->handle()->toArray(),
            // The team of the unit (LGPD, docs/decisoes/0001): barbers and what each one may see.
            'team' => $this->listStaff->handle()->toArray(),
            // Transfers and loans in or out of this unit (docs/decisoes/0003).
            // Commission rules, adjustments, closings and every earning (docs/decisoes/0001 P5, LGPD note).
            'commission' => $this->listCommission->handle(),
            'team_moves' => array_map(fn ($move): array => $move->toArray(), $this->listMoves->handle()),
        ];
    }
}

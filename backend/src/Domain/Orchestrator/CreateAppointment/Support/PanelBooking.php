<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Support;

use Domain\Client\Data\ClientData;
use Domain\Client\Support\PhoneNumber;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\CreateAppointment\Exceptions\ServiceNotFoundException;
use Domain\Orchestrator\PublicBooking\Support\AvailableTimes;
use Domain\Schedule\Data\NewBookingRequestData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Exceptions\BookingForbiddenException;
use Domain\Settings\Data\BookingOptionsData;
use Domain\Settings\Data\PublicServiceData;
use Domain\Team\Actions\FindStaffByUser;
use Domain\Team\Exceptions\StaffServiceUnavailableException;
use Domain\Team\Support\StaffServiceCoverage;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Support\Facades\Auth;

/**
 * The rules shared by the bookings made at the panel (single, series, series cancel): who may act on a barber's
 * agenda, which services may be booked, and the booking row they produce. One place, so they cannot drift apart.
 */
final class PanelBooking
{
    public function __construct(
        private readonly FindStaffByUser $findStaffByUser,
        private readonly CurrentTenant $currentTenant,
    ) {}

    /**
     * The owner acts on any barber of the unit; a barber only on their own record in this unit (closed when none).
     *
     * @return User the signed-in author
     */
    public function authorFor(int $staffId): User
    {
        /** @var User|null $author */
        $author = Auth::user();
        if ($author === null) {
            throw new BookingForbiddenException;
        }
        if ($author->role === UserRole::Owner) {
            return $author;
        }
        $own = $this->findStaffByUser->handle($author->id);
        if ($own === null || $own->id !== $staffId || $own->tenant_id !== $this->currentTenant->id()) {
            throw new BookingForbiddenException;
        }

        return $author;
    }

    /**
     * Every service must be offered by the unit (404) and done by the barber (422); they add up into one.
     *
     * @param  list<int>  $serviceIds
     */
    public static function chosenService(BookingOptionsData $options, array $serviceIds, int $staffId): PublicServiceData
    {
        $offered = array_map(fn (PublicServiceData $item): int => $item->id, $options->services->all());
        if (array_diff($serviceIds, $offered) !== []) {
            throw new ServiceNotFoundException;
        }
        $service = AvailableTimes::services($options, $serviceIds);
        if (StaffServiceCoverage::filter([$staffId], $serviceIds) === []) {
            throw new StaffServiceUnavailableException;
        }

        return $service;
    }

    /**
     * The `confirmed` booking made at the panel for one day.
     *
     * @param  list<int>  $serviceIds
     */
    public static function newBooking(
        int $staffId,
        PublicServiceData $service,
        array $serviceIds,
        string $date,
        string $time,
        string $clientName,
        string $clientWhatsapp,
        string $clientEmail,
        ?ClientData $client,
        ?string $clientNotes,
        int $authorId,
        bool $isFitIn = false,
        ?int $seriesId = null,
    ): NewBookingRequestData {
        $notes = trim((string) preg_replace('/\s+/u', ' ', (string) $clientNotes));

        return new NewBookingRequestData(
            staff_id: $staffId,
            client_name: trim($clientName),
            client_whatsapp: PhoneNumber::digits($clientWhatsapp),
            service_id: $service->id,
            service_ids: $serviceIds,
            service_name: $service->name,
            duration_minutes: $service->duration_minutes,
            date: $date,
            starts_at: $time,
            client_email: $client?->email ?? $clientEmail,
            client_id: $client?->id,
            price_in_cents: $service->price_in_cents,
            client_notes: $notes === '' ? null : $notes,
            status: BookingStatus::Confirmed,
            is_fit_in: $isFitIn,
            series_id: $seriesId,
            created_by_user_id: $authorId,
        );
    }
}

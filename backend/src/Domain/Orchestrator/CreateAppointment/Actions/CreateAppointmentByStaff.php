<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Actions;

use Domain\Client\Actions\FindOrCreateClient;
use Domain\Client\Actions\ListOptedOutClients;
use Domain\Client\Data\ClientContactData;
use Domain\Client\Data\ClientIdsData;
use Domain\Client\Support\PhoneNumber;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Notification\Enums\BookingEmailKind;
use Domain\Orchestrator\ClientEmails\Support\BookingEmails;
use Domain\Orchestrator\CreateAppointment\Data\CreateAppointmentData;
use Domain\Orchestrator\CreateAppointment\Exceptions\ServiceNotFoundException;
use Domain\Orchestrator\PublicBooking\Support\AvailableTimes;
use Domain\Orchestrator\PublicBooking\Support\StaffSlotCheck;
use Domain\Schedule\Actions\CreateBookingRequest;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\NewBookingRequestData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Exceptions\BookingForbiddenException;
use Domain\Schedule\Exceptions\DateInThePastException;
use Domain\Schedule\Exceptions\FitInNotAllowedException;
use Domain\Schedule\Exceptions\SlotUnavailableException;
use Domain\Settings\Actions\ShowBookingOptions;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Actions\FindStaffByUser;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\StaffServiceUnavailableException;
use Domain\Team\Support\StaffServiceCoverage;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Context\TenantClock;
use Domain\Tenant\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The owner (any barber of the unit) or a barber (own agenda only) books a client at the panel. It is born `confirmed`.
 * Same rule and same lock as the public link, without the public window and without the cut of "now" (a started
 * time of today is allowed). The client is told by e-mail (unless they have none or opted out) and the barber/owner get a push.
 */
final class CreateAppointmentByStaff
{
    private const MINUTES_PER_DAY = 1440;

    public function __construct(
        private readonly ShowBookingOptions $showBookingOptions,
        private readonly FindStaffById $findStaff,
        private readonly FindStaffByUser $findStaffByUser,
        private readonly StaffSlotCheck $slotCheck,
        private readonly CreateBookingRequest $createBookingRequest,
        private readonly FindOrCreateClient $findOrCreateClient,
        private readonly ListOptedOutClients $listOptedOut,
        private readonly BookingEmails $emails,
        private readonly NotifyStaffOfPanelBooking $notifyStaff,
        private readonly TenantClock $clock,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(CreateAppointmentData $data): BookingRequestData
    {
        /** @var User $author */
        $author = Auth::user() ?? throw new BookingForbiddenException;
        // Owner-only (D6), decided from the role alone, before any query.
        if ($data->fit_in && $author->role !== UserRole::Owner) {
            throw new FitInNotAllowedException;
        }
        $this->assertCanCreateFor($author, $data->staff_id);

        // Tenant-scoped; a borrowed barber whose loan ended before the day is "not found" (docs/decisoes/0003).
        $staff = $this->findStaff->handle(new StaffIdData(id: $data->staff_id), bookableOn: $data->date);
        if ($data->date < $this->clock->today()->format('Y-m-d')) {
            throw new DateInThePastException;
        }

        $options = $this->showBookingOptions->handle();
        $serviceIds = array_map('intval', $data->service_ids);
        $offered = array_map(fn ($item): int => $item->id, $options->services->all());
        if (array_diff($serviceIds, $offered) !== []) {
            throw new ServiceNotFoundException;
        }
        $service = AvailableTimes::services($options, $serviceIds);
        if (StaffServiceCoverage::filter([$staff->id], $serviceIds) === []) {
            throw new StaffServiceUnavailableException;
        }

        $name = trim($data->client_name);
        $email = mb_strtolower(trim((string) $data->client_email));
        $booking = DB::transaction(function () use ($data, $options, $service, $serviceIds, $staff, $name, $email, $author): BookingRequestData {
            Tenant::query()->whereKey($this->currentTenant->id())->lockForUpdate()->firstOrFail(['id']);
            if ($data->fit_in) {
                // Fit-in skips hours, breaks, blocks, clashes and the service weekdays; vacation still refuses (D10).
                if (AvailableTimes::isOnVacation($data->date, $options->vacation)) {
                    throw new SlotUnavailableException;
                }
                // It must end by 23:59 of the same day: the slot lock compares times inside one date.
                if (self::minutes($data->time) + $service->duration_minutes >= self::MINUTES_PER_DAY) {
                    throw new SlotUnavailableException;
                }
            } else {
                $slots = $this->slotCheck->forDay($staff->id, $data->date, $service, $options, nowMinutes: null);
                if (! $slots->is_open || ! in_array($data->time, $slots->times, true)) {
                    throw new SlotUnavailableException;
                }
            }

            // Only after the slot is confirmed: a refused request must not leave a global client behind.
            $client = $email === '' ? null : $this->findOrCreateClient->handle(new ClientContactData(
                name: $name,
                email: $email,
                phone: PhoneNumber::digits($data->client_whatsapp),
            ));

            return $this->createBookingRequest->handle(new NewBookingRequestData(
                staff_id: $staff->id,
                client_name: $name,
                client_whatsapp: PhoneNumber::digits($data->client_whatsapp),
                service_id: $service->id,
                service_ids: $serviceIds,
                service_name: $service->name,
                duration_minutes: $service->duration_minutes,
                date: $data->date,
                starts_at: $data->time,
                client_email: $client?->email ?? $email,
                client_id: $client?->id,
                price_in_cents: $service->price_in_cents,
                client_notes: self::notes($data->client_notes),
                status: BookingStatus::Confirmed,
                is_fit_in: $data->fit_in,
                created_by_user_id: $author->id,
            ));
        });

        $this->notifyClient($booking, $staff->name);
        $this->notifyStaff->handle($booking, $author->id);

        return $booking;
    }

    /** The owner books for any barber of the unit; a barber only for their own record in this unit (closed when none). */
    private function assertCanCreateFor(User $author, int $staffId): void
    {
        if ($author->role === UserRole::Owner) {
            return;
        }
        $own = $this->findStaffByUser->handle($author->id);
        if ($own === null || $own->id !== $staffId || $own->tenant_id !== $this->currentTenant->id()) {
            throw new BookingForbiddenException;
        }
    }

    /** E-mail "confirmed" for a client who has an e-mail and did not opt out (the e-mail was typed by someone else). */
    private function notifyClient(BookingRequestData $booking, string $staffName): void
    {
        if ($booking->client_email === '') {
            return;
        }
        if ($booking->client_id !== null && $this->listOptedOut->handle(new ClientIdsData(ids: [$booking->client_id])) !== []) {
            return;
        }
        $this->emails->send($booking, BookingEmailKind::Accepted, staffNames: [$booking->staff_id => $staffName]);
    }

    private static function minutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }

    private static function notes(?string $notes): ?string
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', (string) $notes));

        return $clean === '' ? null : $clean;
    }
}

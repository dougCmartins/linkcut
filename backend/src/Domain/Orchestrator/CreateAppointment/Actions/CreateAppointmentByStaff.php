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
use Domain\Orchestrator\CreateAppointment\Support\PanelBooking;
use Domain\Orchestrator\PublicBooking\Support\AvailableTimes;
use Domain\Orchestrator\PublicBooking\Support\StaffSlotCheck;
use Domain\Schedule\Actions\CreateBookingRequest;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Exceptions\DateInThePastException;
use Domain\Schedule\Exceptions\FitInNotAllowedException;
use Domain\Schedule\Exceptions\SlotUnavailableException;
use Domain\Settings\Actions\ShowBookingOptions;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Data\StaffIdData;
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
        private readonly PanelBooking $panelBooking,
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
        /** @var User|null $user */
        $user = Auth::user();
        // Owner-only (D6), decided from the role alone, before any query.
        if ($data->fit_in && $user?->role !== UserRole::Owner) {
            throw new FitInNotAllowedException;
        }
        $author = $this->panelBooking->authorFor($data->staff_id);

        // Tenant-scoped; a borrowed barber whose loan ended before the day is "not found" (docs/decisoes/0003).
        $staff = $this->findStaff->handle(new StaffIdData(id: $data->staff_id), bookableOn: $data->date);
        if ($data->date < $this->clock->today()->format('Y-m-d')) {
            throw new DateInThePastException;
        }

        $options = $this->showBookingOptions->handle();
        $serviceIds = array_map('intval', $data->service_ids);
        $service = PanelBooking::chosenService($options, $serviceIds, $staff->id);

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

            return $this->createBookingRequest->handle(PanelBooking::newBooking(
                staffId: $staff->id,
                service: $service,
                serviceIds: $serviceIds,
                date: $data->date,
                time: $data->time,
                clientName: $name,
                clientWhatsapp: $data->client_whatsapp,
                clientEmail: $email,
                client: $client,
                clientNotes: $data->client_notes,
                authorId: $author->id,
                isFitIn: $data->fit_in,
            ));
        });

        $this->notifyClient($booking, $staff->name);
        $this->notifyStaff->handle($booking, $author->id);

        return $booking;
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
}

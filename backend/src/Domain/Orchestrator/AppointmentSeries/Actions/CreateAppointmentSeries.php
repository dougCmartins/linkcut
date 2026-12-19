<?php

declare(strict_types=1);

namespace Domain\Orchestrator\AppointmentSeries\Actions;

use Carbon\CarbonImmutable;
use Domain\Client\Actions\FindOrCreateClient;
use Domain\Client\Data\ClientContactData;
use Domain\Client\Support\PhoneNumber;
use Domain\Orchestrator\AppointmentSeries\Data\CreateSeriesData;
use Domain\Orchestrator\AppointmentSeries\Data\SeriesResultData;
use Domain\Orchestrator\AppointmentSeries\Data\SkippedOccurrenceData;
use Domain\Orchestrator\CreateAppointment\Actions\NotifyStaffOfPanelBooking;
use Domain\Orchestrator\CreateAppointment\Support\PanelBooking;
use Domain\Orchestrator\PublicBooking\Support\StaffSlotCheck;
use Domain\Schedule\Actions\CreateBookingRequest;
use Domain\Schedule\Actions\CreateBookingSeries;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\NewBookingSeriesData;
use Domain\Schedule\Exceptions\DateInThePastException;
use Domain\Schedule\Exceptions\SlotUnavailableException;
use Domain\Settings\Actions\ShowBookingOptions;
use Domain\Team\Actions\FindStaffById;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Context\TenantClock;
use Domain\Tenant\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\LaravelData\DataCollection;

/**
 * A weekly or biweekly series made at the panel (F08). Same refusals as a single booking (CreateAppointmentByStaff),
 * in the same order and before any write. Then, under one transaction and the unit lock, every occurrence is checked:
 * the busy ones are skipped and reported (D4 = B), the free ones are booked `confirmed` with the same `series_id`.
 * Nothing is written when every occurrence fails (no booking, no series, no client). One summary push, no e-mail (D5 = A).
 */
final class CreateAppointmentSeries
{
    public function __construct(
        private readonly ShowBookingOptions $showBookingOptions,
        private readonly FindStaffById $findStaff,
        private readonly PanelBooking $panelBooking,
        private readonly StaffSlotCheck $slotCheck,
        private readonly CreateBookingRequest $createBookingRequest,
        private readonly CreateBookingSeries $createBookingSeries,
        private readonly FindOrCreateClient $findOrCreateClient,
        private readonly NotifyStaffOfPanelBooking $notifyStaff,
        private readonly TenantClock $clock,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(CreateSeriesData $data): SeriesResultData
    {
        $author = $this->panelBooking->authorFor($data->staff_id);

        // Tenant-scoped; whether the barber can still be booked on each day is checked per occurrence below.
        $staff = $this->findStaff->handle(new StaffIdData(id: $data->staff_id));
        if ($data->date < $this->clock->today()->format('Y-m-d')) {
            throw new DateInThePastException;
        }

        $options = $this->showBookingOptions->handle();
        $serviceIds = array_map('intval', $data->service_ids);
        $service = PanelBooking::chosenService($options, $serviceIds, $staff->id);

        /** @var list<SkippedOccurrenceData> $skipped */
        $skipped = [];
        $bookableDates = [];
        foreach ($this->dates($data) as $date) {
            if ($this->isBookableOn($staff->id, $date)) {
                $bookableDates[] = $date;
            } else {
                $skipped[] = new SkippedOccurrenceData(date: $date, code: SkippedOccurrenceData::STAFF_NOT_BOOKABLE);
            }
        }

        $name = trim($data->client_name);
        $email = mb_strtolower(trim((string) $data->client_email));
        [$seriesId, $created, $skipped] = DB::transaction(function () use ($data, $options, $service, $serviceIds, $staff, $bookableDates, $skipped, $name, $email, $author): array {
            Tenant::query()->whereKey($this->currentTenant->id())->lockForUpdate()->firstOrFail(['id']);
            $freeDates = [];
            foreach ($bookableDates as $date) {
                $slots = $this->slotCheck->forDay($staff->id, $date, $service, $options, nowMinutes: null);
                if ($slots->is_open && in_array($data->time, $slots->times, true)) {
                    $freeDates[] = $date;
                } else {
                    $skipped[] = new SkippedOccurrenceData(date: $date, code: SkippedOccurrenceData::SLOT_UNAVAILABLE);
                }
            }
            if ($freeDates === []) {
                throw new SlotUnavailableException;
            }

            // Only after a free occurrence: a refused series must not leave a global client behind (P6).
            $client = $email === '' ? null : $this->findOrCreateClient->handle(new ClientContactData(
                name: $name,
                email: $email,
                phone: PhoneNumber::digits($data->client_whatsapp),
            ));
            $seriesId = $this->createBookingSeries->handle(new NewBookingSeriesData(
                staff_id: $staff->id,
                client_id: $client?->id,
                created_by_user_id: $author->id,
                periodicity: $data->periodicity,
                occurrences: $data->occurrences,
                starts_on: $data->date,
            ));

            $created = array_map(fn (string $date): BookingRequestData => $this->createBookingRequest->handle(PanelBooking::newBooking(
                staffId: $staff->id,
                service: $service,
                serviceIds: $serviceIds,
                date: $date,
                time: $data->time,
                clientName: $name,
                clientWhatsapp: $data->client_whatsapp,
                clientEmail: $email,
                client: $client,
                clientNotes: $data->client_notes,
                authorId: $author->id,
                seriesId: $seriesId,
            )), $freeDates);

            return [$seriesId, $created, $skipped];
        });

        usort($skipped, fn (SkippedOccurrenceData $a, SkippedOccurrenceData $b): int => strcmp($a->date, $b->date));
        Log::info('schedule_series_created', [
            'series_id' => $seriesId,
            'staff_id' => $staff->id,
            'created' => count($created),
            'skipped' => count($skipped),
        ]);
        $this->notifyStaff->handle($created[0], $author->id, occurrences: count($created));

        return new SeriesResultData(
            series_id: $seriesId,
            created: new DataCollection(BookingRequestData::class, $created),
            skipped: new DataCollection(SkippedOccurrenceData::class, $skipped),
        );
    }

    /** A borrowed barber whose loan ends before the day, or the origin row of a loan not over by then, is not bookable on it. */
    private function isBookableOn(int $staffId, string $date): bool
    {
        try {
            $this->findStaff->handle(new StaffIdData(id: $staffId), bookableOn: $date);

            return true;
        } catch (StaffNotFoundException) {
            return false;
        }
    }

    /** @return list<string> the day of every occurrence, the first one included */
    private function dates(CreateSeriesData $data): array
    {
        $first = CarbonImmutable::createFromFormat('!Y-m-d', $data->date);

        return array_map(
            fn (int $index): string => $first->addDays($index * $data->stepDays())->format('Y-m-d'),
            range(0, $data->occurrences - 1),
        );
    }
}

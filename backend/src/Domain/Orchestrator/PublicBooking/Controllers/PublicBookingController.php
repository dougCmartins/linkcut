<?php

declare(strict_types=1);

namespace Domain\Orchestrator\PublicBooking\Controllers;

use Domain\Orchestrator\PublicBooking\Actions\RequestBooking;
use Domain\Orchestrator\PublicBooking\Actions\ShowAvailability;
use Domain\Orchestrator\PublicBooking\Data\AvailabilityData;
use Domain\Orchestrator\PublicBooking\Data\AvailabilityQueryData;
use Domain\Orchestrator\PublicBooking\Data\BookingConfirmationData;
use Domain\Orchestrator\PublicBooking\Data\BookingRequestInputData;
use Domain\Orchestrator\PublicBooking\Data\PublicStaffQueryData;
use Domain\Orchestrator\StaffPhoto\Actions\ListPublicStaffWithPhotos;
use Domain\Team\Data\PublicStaffData;
use Spatie\LaravelData\DataCollection;

final class PublicBookingController
{
    public function availability(AvailabilityQueryData $data, ShowAvailability $action): AvailabilityData
    {
        return $action->handle($data);
    }

    /** @return DataCollection<int, PublicStaffData> */
    public function staff(PublicStaffQueryData $query, ListPublicStaffWithPhotos $action): DataCollection
    {
        return $action->handle(array_map('intval', $query->service_ids ?? []));
    }

    public function store(BookingRequestInputData $data, RequestBooking $action): BookingConfirmationData
    {
        return $action->handle($data);
    }
}

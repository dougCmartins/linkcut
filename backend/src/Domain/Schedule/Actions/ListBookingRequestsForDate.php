<?php

declare(strict_types=1);

namespace Domain\Schedule\Actions;

use Domain\Schedule\Data\AgendaScopeData;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Spatie\LaravelData\DataCollection;

/** The agenda grid read: every booking of a day but the rejected ones, by time, limited to what the scope allows. */
final class ListBookingRequestsForDate
{
    /** @return DataCollection<int, BookingRequestData> */
    public function handle(string $date, AgendaScopeData $scope): DataCollection
    {
        $requests = BookingRequest::query()
            ->where('date', $date)
            ->where('status', '!=', BookingStatus::Rejected)
            ->visibleTo($scope)
            ->chronological()
            ->get();

        return BookingRequestData::collect($requests, DataCollection::class);
    }
}

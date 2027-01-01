<?php

declare(strict_types=1);

namespace Domain\Schedule\Actions;

use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Exceptions\InvalidStatusTransitionException;
use Domain\Schedule\Models\BookingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Moves a request from one status to another; anything but the expected current status is refused, and so is another date when one is required. */
final class ChangeBookingStatus
{
    /** @param  ?string  $requiredDate  when given, the appointment's date has to be this one (checked on the locked row). */
    public function handle(BookingRequestIdData $id, BookingStatus $from, BookingStatus $to, ?string $requiredDate = null): BookingRequest
    {
        // The row lock only holds inside a transaction: two taps on "Aceitar" cannot both win.
        $request = DB::transaction(function () use ($id, $from, $to, $requiredDate): BookingRequest {
            $request = BookingRequest::query()->lockForUpdate()->find($id->id) ?? throw new BookingRequestNotFoundException;
            // Both checks run on the locked row and before the update, so nothing is written when either refuses.
            if ($request->status !== $from || ($requiredDate !== null && $request->date !== $requiredDate)) {
                throw new InvalidStatusTransitionException;
            }

            $request->update([
                'status' => $to,
                'completed_at' => $to === BookingStatus::Completed ? now() : null,
            ]);

            return $request;
        });
        Log::info('schedule_booking_status_changed', ['booking_request_id' => $request->id, 'from' => $from->value, 'to' => $to->value]);

        return $request;
    }
}

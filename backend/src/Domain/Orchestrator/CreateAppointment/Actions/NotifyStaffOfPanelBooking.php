<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Actions;

use Carbon\CarbonImmutable;
use Domain\Notification\Actions\NotifyUsers;
use Domain\Notification\Data\PushMessageData;
use Domain\Notification\Data\UsersPushData;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;

/**
 * Push for a booking made at the panel (F124): the barber and the owner of the organization, never the author.
 * Only these user ids, never every device of the unit. No recipient left = no push.
 */
final class NotifyStaffOfPanelBooking
{
    public function __construct(
        private readonly NotifyUsers $notifyUsers,
        private readonly CurrentTenant $currentTenant,
    ) {}

    public function handle(BookingRequestData $booking, ?int $authorUserId): void
    {
        $staffUserId = Staff::query()->whereKey($booking->staff_id)->value('user_id');
        $ownerUserId = Tenant::query()
            ->whereKey($this->currentTenant->id())
            ->join('organizations', 'organizations.id', '=', 'tenants.organization_id')
            ->value('organizations.owner_user_id');

        $userIds = array_values(array_filter(
            array_unique(array_filter([$staffUserId ? (int) $staffUserId : null, $ownerUserId ? (int) $ownerUserId : null])),
            fn (int $userId): bool => $userId !== $authorUserId,
        ));
        if ($userIds === []) {
            return;
        }

        $this->notifyUsers->handle(new UsersPushData(
            tenant_id: $this->currentTenant->id(),
            user_ids: $userIds,
            message: new PushMessageData(
                title: __('notification.panel_booking.title'),
                body: __('notification.panel_booking.body', [
                    'client' => $booking->client_name,
                    'service' => $booking->service_name,
                    'date' => CarbonImmutable::parse($booking->date)->format('d/m'),
                    'time' => $booking->starts_at,
                ]),
                url: '/painel',
                tag: "panel-booking-{$booking->id}",
            ),
        ));
    }
}

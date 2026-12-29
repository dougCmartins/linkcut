<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Carbon\CarbonImmutable;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Data\ListTabsQueryData;
use Domain\Sales\Actions\ListTabs as ListUnitTabs;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Actions\FindStaffByUser;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/**
 * Tabs of the unit, newest first: every open one, or the ones closed on a day (today by default). The day is the one
 * of the closing in the unit timezone, the same of the revenue, not the day the tab was opened.
 * The owner sees them all; a barber only those of appointments that are theirs now.
 */
final class ListTabs
{
    public function __construct(
        private readonly ListUnitTabs $listTabs,
        private readonly FindStaffByUser $findStaffByUser,
        private readonly CurrentTenant $currentTenant,
        private readonly TenantClock $clock,
    ) {}

    /** @return DataCollection<int, TabData> */
    public function handle(ListTabsQueryData $query): DataCollection
    {
        [$from, $until] = $query->status === TabStatus::Closed ? $this->dayBounds($query->date) : [null, null];

        /** @var User|null $user */
        $user = Auth::user();
        $allowedBookingIds = $user?->role === UserRole::Owner
            ? null
            : fn (array $bookingIds): array => $this->ownBookingIds($bookingIds, $user);

        return TabData::collect($this->listTabs->handle($query->status, $from, $until, $allowedBookingIds), DataCollection::class);
    }

    /**
     * Which of these appointments are of the barber now, in one query, never one per tab.
     *
     * @param  list<int>  $bookingIds
     * @return list<int>
     */
    private function ownBookingIds(array $bookingIds, ?User $user): array
    {
        $own = $user !== null ? $this->findStaffByUser->handle($user->id) : null;
        if ($own === null || $own->tenant_id !== $this->currentTenant->id()) {
            return [];
        }

        return BookingRequest::query()
            ->whereKey($bookingIds)
            ->where('staff_id', $own->id)
            ->pluck('id')
            ->all();
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} the day in the unit timezone, as instants of the database timezone */
    private function dayBounds(?string $date): array
    {
        $today = $this->clock->today();
        $day = $date === null ? $today : CarbonImmutable::parse($date, $today->getTimezone());
        $storage = (string) config('app.timezone');

        return [$day->setTimezone($storage), $day->addDay()->setTimezone($storage)];
    }
}

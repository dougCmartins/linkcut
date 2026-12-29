<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Carbon\CarbonImmutable;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Data\ListTabsQueryData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Schedule\Models\BookingRequest;
use Domain\Team\Actions\FindStaffByUser;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Context\TenantClock;
use Illuminate\Database\Eloquent\Collection;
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
        private readonly FindStaffByUser $findStaffByUser,
        private readonly CurrentTenant $currentTenant,
        private readonly TenantClock $clock,
    ) {}

    /** @return DataCollection<int, TabData> */
    public function handle(ListTabsQueryData $query): DataCollection
    {
        $tabs = Tab::query()
            ->where('status', $query->status)
            ->when($query->status === TabStatus::Closed, function ($builder) use ($query): void {
                [$from, $until] = $this->dayBounds($query->date);
                $builder->where('closed_at', '>=', $from)->where('closed_at', '<', $until);
            })
            ->orderByDesc('id')
            ->get();

        /** @var User|null $user */
        $user = Auth::user();
        if ($user?->role !== UserRole::Owner) {
            $tabs = $this->ownTabs($tabs, $user);
        }
        $tabs->load([
            'items' => fn ($items) => $items->orderBy('id'),
            'payments' => fn ($payments) => $payments->orderBy('id'),
        ]);

        return TabData::collect(
            $tabs->map(fn (Tab $tab): TabData => TabData::fromModels($tab, $tab->items, $tab->payments))->all(),
            DataCollection::class,
        );
    }

    /**
     * The appointments are checked in one query, never one per tab. A walk-in sale has none, so it is left out.
     *
     * @param  Collection<int, Tab>  $tabs
     * @return Collection<int, Tab>
     */
    private function ownTabs(Collection $tabs, ?User $user): Collection
    {
        $own = $user !== null ? $this->findStaffByUser->handle($user->id) : null;
        if ($own === null || $own->tenant_id !== $this->currentTenant->id()) {
            return new Collection;
        }
        $ownBookingIds = BookingRequest::query()
            ->whereKey($tabs->pluck('booking_request_id')->filter()->all())
            ->where('staff_id', $own->id)
            ->pluck('id')
            ->all();

        return $tabs->whereIn('booking_request_id', $ownBookingIds)->values();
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

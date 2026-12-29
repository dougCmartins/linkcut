<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffAgenda\Actions\AssertCanActOnBooking;
use Domain\Sales\Actions\DeleteTabItem;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Takes an item off an open tab. */
final class RemoveTabItem
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly AssertCanActOnBooking $assertCanActOnBooking,
        private readonly DeleteTabItem $deleteItem,
    ) {}

    public function handle(TabIdData $id, int $itemId): TabData
    {
        return DB::transaction(function () use ($id, $itemId): TabData {
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            $this->assertCanManage($tab);

            return $this->deleteItem->handle($tab->id, $itemId);
        });
    }

    /** The owner acts on any tab; a barber only on the tab of their own appointment. */
    private function assertCanManage(TabData $tab): void
    {
        if ($tab->booking_request_id !== null) {
            $this->assertCanActOnBooking->handle(new BookingRequestIdData(id: $tab->booking_request_id));

            return;
        }
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }
    }
}

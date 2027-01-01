<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Data\ChangeTabItemData;
use Domain\Sales\Actions\ChangeTabItem as ChangeItemPricing;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Data\ChangeTabItemData as ChangeItemPricingData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Owner only (AC37): courtesy, item discount and item value on one line of an open tab. The barber of the appointment
 * puts items on the tab and takes them off, but never changes what a line is worth.
 * The item is looked for inside the tab of the route, so a line of another tab of the same unit is "not found".
 */
final class ChangeTabItem
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly ChangeItemPricing $changePricing,
    ) {}

    public function handle(TabIdData $id, int $itemId, ChangeTabItemData $data): TabData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        return DB::transaction(function () use ($id, $itemId, $data): TabData {
            // The lock comes first: the change below must see the tab as it is once any other change is done.
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));

            return $this->changePricing->handle(new ChangeItemPricingData(
                tab_id: $tab->id,
                item_id: $itemId,
                is_courtesy: $data->is_courtesy,
                discount_in_cents: $data->discount_in_cents,
                charged_in_cents: $data->charged_in_cents,
            ));
        });
    }
}

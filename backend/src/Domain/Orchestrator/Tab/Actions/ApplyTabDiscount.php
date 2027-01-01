<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Data\ApplyTabDiscountData;
use Domain\Sales\Actions\ApplyTabDiscount as ApplyDiscountToTab;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Data\ApplyTabDiscountData as ApplyDiscountToTabData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Owner only (AC37): the discount of the whole tab, in cents or as a percent. It is kept on the tab and only split
 * across the lines when the tab is sealed (Sales\Actions\SealTab), so a later item changes the split, not the amount.
 */
final class ApplyTabDiscount
{
    public function __construct(
        private readonly FindTab $findTab,
        private readonly ApplyDiscountToTab $applyDiscount,
    ) {}

    public function handle(TabIdData $id, ApplyTabDiscountData $data): TabData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        return DB::transaction(function () use ($id, $data): TabData {
            // The lock comes first: the subtotal the discount is measured against must be the one of now.
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));

            return $this->applyDiscount->handle(new ApplyDiscountToTabData(
                tab_id: $tab->id,
                discount_in_cents: $data->discount_in_cents,
                percent: $data->percent,
            ));
        });
    }
}

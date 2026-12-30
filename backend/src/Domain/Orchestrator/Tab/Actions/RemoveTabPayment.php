<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Actions;

use Domain\Sales\Actions\DeleteTabPayment;
use Domain\Sales\Actions\FindTab;
use Domain\Sales\Actions\FindTabBookingId;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Schedule\Models\BookingRequest;
use Illuminate\Support\Facades\DB;

/** Takes a payment off an open tab. */
final class RemoveTabPayment
{
    public function __construct(
        private readonly FindTabBookingId $findBookingId,
        private readonly FindTab $findTab,
        private readonly AssertCanManageTab $assertCanManage,
        private readonly DeleteTabPayment $deletePayment,
    ) {}

    public function handle(TabIdData $id, int $paymentId): TabData
    {
        $bookingId = $this->findBookingId->handle($id);

        return DB::transaction(function () use ($id, $paymentId, $bookingId): TabData {
            // Same lock order as "Concluir" (appointment, then tab), so the two cannot deadlock.
            if ($bookingId !== null) {
                BookingRequest::query()->lockForUpdate()->find($bookingId);
            }
            $tab = $this->findTab->handle(new TabIdData(id: $id->id, lock: true));
            $this->assertCanManage->handle($tab);

            return $this->deletePayment->handle($tab->id, $paymentId);
        });
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Controllers;

use Domain\Orchestrator\Tab\Actions\AddTabItem;
use Domain\Orchestrator\Tab\Actions\ApplyTabDiscount;
use Domain\Orchestrator\Tab\Actions\ChangeTabItem;
use Domain\Orchestrator\Tab\Actions\CloseTab;
use Domain\Orchestrator\Tab\Actions\DiscardTab;
use Domain\Orchestrator\Tab\Actions\ListTabs;
use Domain\Orchestrator\Tab\Actions\OpenTabFromAgenda;
use Domain\Orchestrator\Tab\Actions\OpenWalkInTab;
use Domain\Orchestrator\Tab\Actions\RecordTabPayment;
use Domain\Orchestrator\Tab\Actions\RemoveTabItem;
use Domain\Orchestrator\Tab\Actions\RemoveTabPayment;
use Domain\Orchestrator\Tab\Actions\ReopenTab;
use Domain\Orchestrator\Tab\Actions\ShowTab;
use Domain\Orchestrator\Tab\Data\AddTabItemData;
use Domain\Orchestrator\Tab\Data\ApplyTabDiscountData;
use Domain\Orchestrator\Tab\Data\ChangeTabItemData;
use Domain\Orchestrator\Tab\Data\ListTabsQueryData;
use Domain\Orchestrator\Tab\Data\OpenWalkInTabData;
use Domain\Orchestrator\Tab\Data\RecordTabPaymentData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Data\TabIdData;
use Domain\Schedule\Data\BookingRequestIdData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Spatie\LaravelData\DataCollection;

final class TabController
{
    /** @return DataCollection<int, TabData> */
    public function index(ListTabsQueryData $query, ListTabs $action): DataCollection
    {
        return $action->handle($query);
    }

    public function show(int $id, ShowTab $action): TabData
    {
        return $action->handle(new TabIdData(id: $id));
    }

    public function store(OpenWalkInTabData $data, OpenWalkInTab $action): TabData
    {
        return $action->handle($data);
    }

    /** 201 when the tab is created, 200 when the appointment already had it. */
    public function fromBooking(int $bookingRequestId, OpenTabFromAgenda $action): JsonResponse
    {
        $opened = $action->handle(new BookingRequestIdData(id: $bookingRequestId));

        return new JsonResponse($opened->tab, $opened->already_existed ? JsonResponse::HTTP_OK : JsonResponse::HTTP_CREATED);
    }

    public function addItem(int $id, AddTabItemData $data, AddTabItem $action): TabData
    {
        return $action->handle(new TabIdData(id: $id), $data);
    }

    public function removeItem(int $id, int $itemId, RemoveTabItem $action): TabData
    {
        return $action->handle(new TabIdData(id: $id), $itemId);
    }

    public function changeItem(int $id, int $itemId, ChangeTabItemData $data, ChangeTabItem $action): TabData
    {
        return $action->handle(new TabIdData(id: $id), $itemId, $data);
    }

    public function discount(int $id, ApplyTabDiscountData $data, ApplyTabDiscount $action): TabData
    {
        return $action->handle(new TabIdData(id: $id), $data);
    }

    public function addPayment(int $id, RecordTabPaymentData $data, RecordTabPayment $action): TabData
    {
        return $action->handle(new TabIdData(id: $id), $data);
    }

    public function removePayment(int $id, int $paymentId, RemoveTabPayment $action): TabData
    {
        return $action->handle(new TabIdData(id: $id), $paymentId);
    }

    public function destroy(int $id, DiscardTab $action): Response
    {
        $action->handle(new TabIdData(id: $id));

        return response()->noContent();
    }

    /** Closing and reopening create nothing: 200, not the 201 a returned Data gives to every POST. */
    public function close(int $id, CloseTab $action): JsonResponse
    {
        return new JsonResponse($action->handleForUser(new TabIdData(id: $id))->tab);
    }

    public function reopen(int $id, ReopenTab $action, ShowTab $showTab): JsonResponse
    {
        $tabId = new TabIdData(id: $id);
        $action->handle($tabId);

        return new JsonResponse($showTab->handle($tabId));
    }
}

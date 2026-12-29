<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Support;

use Closure;
use Domain\Catalog\Models\Product;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Actions\OpenTabForBooking;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;

/** Tabs for the tests of the routes. */
trait TabFixtures
{
    use ScheduleFixtures;

    protected function productId(User $owner, int $priceInCents = 3500): int
    {
        return $this->inUnit($owner, fn (): int => Product::query()->create([
            'name' => 'Pomada', 'price_in_cents' => $priceInCents, 'is_active' => true, 'position' => 1,
        ])->id);
    }

    /** An open sale of one R$ 35 product, made through the routes; the owner stays signed in. */
    protected function openWalkIn(User $owner): int
    {
        $productId = $this->productId($owner);
        $this->actingAsOwner($owner);
        $tabId = (int) $this->postJson('/api/sales/tabs')->assertSuccessful()->json('id');
        $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'product', 'ref_id' => $productId])->assertSuccessful();

        return $tabId;
    }

    /** @return array{0: int, 1: BookingRequest} the open tab of a confirmed appointment of today, and the appointment */
    protected function openBookingTab(User $owner, ?int $staffId = null, string $startsAt = '15:00'): array
    {
        $booking = $this->bookingRequest($owner, '2026-10-19', $startsAt, BookingStatus::Confirmed, attributes: $staffId !== null ? ['staff_id' => $staffId] : []);

        return [
            $this->inUnit($owner, fn (): int => app(OpenTabForBooking::class)->handle(new BookingRequestIdData(id: $booking->id))->id),
            $booking,
        ];
    }

    protected function inUnit(User $owner, Closure $callback): mixed
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, $callback);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Tests\Support\TabFixtures;
use Domain\Sales\Models\TabItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AC40: the whole bill at once — service and product, a courtesy, 10% off the tab, a tip and two payments — adds up
 * to the cent, and closing it again after a reopen gives the same numbers.
 */
final class FullTabTest extends TestCase
{
    use RefreshDatabase;
    use TabFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    /** AC40 */
    public function test_full_tab_adds_up_to_the_cent(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->fullTab($owner);

        // Act
        $closed = $this->postJson("/api/sales/tabs/{$tabId}/close");

        // Assert: subtotal 8333 (5000 + 3333, the courtesy charges 0), 10% = 833, and a R$ 2,50 tip on top.
        $closed->assertOk()->assertJsonPath('status', 'closed');
        $this->assertSame([8333, 833, 250, 7750, 7750], [
            $closed->json('subtotal_in_cents'),
            $closed->json('discount_in_cents'),
            $closed->json('tip_in_cents'),
            $closed->json('total_in_cents'),
            $closed->json('paid_in_cents'),
        ]);

        $charged = $closed->json('items.*.charged_in_cents');
        $shares = $closed->json('items.*.tab_discount_share_in_cents');
        $this->assertSame([5000, 3333, 0, 250], $charged);
        $this->assertSame([500, 333, 0, 0], $shares, 'The discount is split between the charged lines only.');

        // Not a cent is lost on the way: items − discount = total, and the tip is the only part that is no revenue.
        $this->assertSame($closed->json('total_in_cents'), array_sum($charged) - $closed->json('discount_in_cents'));
        $this->assertSame($closed->json('discount_in_cents'), array_sum($shares));
        $revenue = array_sum($charged) - $closed->json('tip_in_cents') - $closed->json('discount_in_cents');
        $this->assertSame(7500, $revenue);
        $this->inUnit($owner, function () use ($revenue): void {
            $this->assertSame($revenue, (int) RevenueEntry::query()->sole()->price_in_cents);
            $commission = CommissionEntry::query()->sole();
            // The charged service less its share of the tab discount, at 50%.
            $this->assertSame([4500, 500, 2250], [(int) $commission->base_in_cents, (int) $commission->percent, (int) $commission->amount_in_cents]);
        });
    }

    /** Reopening undoes the closing and nothing else: the same bill closes to the same numbers. */
    public function test_reopen_and_close_again_gives_the_same_numbers(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->fullTab($owner);
        $first = $this->postJson("/api/sales/tabs/{$tabId}/close")->assertOk();
        $firstLedger = $this->ledger($owner);

        // Act
        $reopened = $this->postJson("/api/sales/tabs/{$tabId}/reopen");
        $afterReopen = [$this->shares($owner, $tabId), $this->inUnit($owner, fn (): array => [RevenueEntry::query()->count(), CommissionEntry::query()->count()])];
        $second = $this->postJson("/api/sales/tabs/{$tabId}/close");

        // Assert
        $reopened->assertOk()->assertJsonPath('status', 'open');
        $this->assertSame([[0, 0, 0, 0], [0, 0]], $afterReopen, 'Reopening zeroes the split and takes the ledger rows away.');
        $second->assertOk();
        $this->assertSame($first->json(), $second->json());
        $this->assertSame($firstLedger, $this->ledger($owner));
    }

    /**
     * The bill of AC40 on the tab of an appointment, still open: "Corte" (R$ 50, 50% of commission), a product of
     * R$ 33,33, a second product of R$ 20 given away, 10% off the tab, a R$ 2,50 tip and two payments that settle it.
     */
    private function fullTab(User $owner): int
    {
        [$tabId] = $this->openBookingTab($owner);
        $this->actingAsOwner($owner);
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $this->serviceId($owner, 'Corte'), 'staff_id' => null, 'percent' => 500, 'starts_on' => '2026-01-01',
        ])->assertSuccessful();

        $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'product', 'ref_id' => $this->productId($owner, 3333)])->assertSuccessful();
        $gift = $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'product', 'ref_id' => $this->productId($owner, 2000)])
            ->assertSuccessful()->json('items.2.id');
        $this->patchJson("/api/sales/tabs/{$tabId}/items/{$gift}", ['is_courtesy' => true])->assertOk();
        $this->putJson("/api/sales/tabs/{$tabId}/discount", ['percent' => 10])->assertOk();
        $this->postJson("/api/sales/tabs/{$tabId}/items", ['kind' => 'tip', 'amount_in_cents' => 250])->assertSuccessful();
        foreach ([['pix', 3000], ['cash', 4750]] as [$method, $amount]) {
            $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => $method, 'amount_in_cents' => $amount])->assertSuccessful();
        }

        return $tabId;
    }

    /** @return array{0: list<int>, 1: list<int>} the money of the revenue row and of the commission row */
    private function ledger(User $owner): array
    {
        return $this->inUnit($owner, function (): array {
            $revenue = RevenueEntry::query()->sole();
            $commission = CommissionEntry::query()->sole();

            return [
                [(int) $revenue->price_in_cents, (int) $revenue->cost_in_cents],
                [(int) $commission->base_in_cents, (int) $commission->percent, (int) $commission->amount_in_cents],
            ];
        });
    }

    /** @return list<int> the share of the tab discount written on each line */
    private function shares(User $owner, int $tabId): array
    {
        return $this->inUnit($owner, fn (): array => TabItem::query()->where('tab_id', $tabId)->orderBy('id')
            ->pluck('tab_discount_share_in_cents')->map(static fn (mixed $share): int => (int) $share)->all());
    }
}

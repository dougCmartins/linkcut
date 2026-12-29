<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Finance\Models\RevenueEntry;
use Domain\Orchestrator\Tab\Tests\Support\TabFixtures;
use Domain\Sales\Enums\CardBrand;
use Domain\Sales\Enums\CardKind;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Payments of a tab through the routes: what is accepted, how they add up and when they can change. */
final class TabPaymentTest extends TestCase
{
    use RefreshDatabase;
    use TabFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_card_requires_kind_and_brand(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $url = "/api/sales/tabs/{$this->openWalkIn($owner)}/payments";
        $card = ['method' => 'card', 'amount_in_cents' => 1000];

        // Act
        $refusals = [
            [['card_kind', 'card_brand'], $this->postJson($url, $card)],
            [['card_kind'], $this->postJson($url, [...$card, 'card_brand' => 'visa'])],
            [['card_brand'], $this->postJson($url, [...$card, 'card_kind' => 'credit'])],
            [['card_kind'], $this->postJson($url, [...$card, 'card_kind' => 'voucher', 'card_brand' => 'visa'])],
            [['card_brand'], $this->postJson($url, [...$card, 'card_kind' => 'debit', 'card_brand' => 'diners'])],
            [['card_kind', 'card_brand'], $this->postJson($url, [...$card, 'card_kind' => null, 'card_brand' => null])],
        ];
        $savedAfterRefusals = $this->inUnit($owner, fn (): int => TabPayment::query()->count());
        $accepted = [];
        foreach (['visa', 'mastercard', 'elo', 'amex', 'hipercard', 'other'] as $index => $brand) {
            $accepted[] = $this->postJson($url, [...$card, 'card_kind' => $index % 2 === 0 ? 'credit' : 'debit', 'card_brand' => $brand]);
        }

        // Assert
        foreach ($refusals as [$fields, $response]) {
            $response->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED');
            $this->assertEqualsCanonicalizing($fields, array_keys($response->json('errors')));
        }
        $this->assertSame(0, $savedAfterRefusals);
        foreach ($accepted as $response) {
            $response->assertSuccessful();
        }
        $this->assertSame(CardBrand::cases(), $this->inUnit($owner, fn (): array => TabPayment::query()->orderBy('id')->get()->pluck('card_brand')->all()));
        $this->assertSame(CardKind::Debit, $this->inUnit($owner, fn () => TabPayment::query()->where('card_brand', 'mastercard')->sole()->card_kind));
    }

    public function test_other_methods_refuse_brand(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $url = "/api/sales/tabs/{$this->openWalkIn($owner)}/payments";

        // Act
        $refusals = [];
        foreach (['cash', 'pix'] as $method) {
            $payment = ['method' => $method, 'amount_in_cents' => 1000];
            $refusals[] = [['card_brand'], $this->postJson($url, [...$payment, 'card_brand' => 'visa'])];
            $refusals[] = [['card_kind'], $this->postJson($url, [...$payment, 'card_kind' => 'credit'])];
            $refusals[] = [['card_kind', 'card_brand'], $this->postJson($url, [...$payment, 'card_kind' => 'credit', 'card_brand' => 'visa'])];
        }
        $refusals[] = [['method'], $this->postJson($url, ['method' => 'check', 'amount_in_cents' => 1000])];
        $refusals[] = [['method'], $this->postJson($url, ['amount_in_cents' => 1000])];

        // Assert
        foreach ($refusals as [$fields, $response]) {
            $response->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED');
            $this->assertEqualsCanonicalizing($fields, array_keys($response->json('errors')));
        }
        $this->assertSame(0, $this->inUnit($owner, fn (): int => TabPayment::query()->count()));
    }

    public function test_amount_must_be_positive(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $url = "/api/sales/tabs/{$this->openWalkIn($owner)}/payments";

        // Act: the last one is over the limit of a typed amount (R$ 100.000,00).
        $refusals = [$this->postJson($url, ['method' => 'pix'])];
        foreach ([0, -1, 10.5, 'abc', null, 10_000_001] as $amount) {
            $refusals[] = $this->postJson($url, ['method' => 'pix', 'amount_in_cents' => $amount]);
        }

        // Assert
        foreach ($refusals as $response) {
            $response->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED');
            $this->assertSame(['amount_in_cents'], array_keys($response->json('errors')));
        }
        $this->assertSame(0, $this->inUnit($owner, fn (): int => TabPayment::query()->count()));
    }

    public function test_split_payment_and_close_without_payment(): void
    {
        // Arrange: three sales of R$ 35.
        $owner = $this->barbershop();
        [$split, $unpaid, $overpaid] = [$this->openWalkIn($owner), $this->openWalkIn($owner), $this->openWalkIn($owner)];

        // Act
        $first = $this->postJson("/api/sales/tabs/{$split}/payments", ['method' => 'cash', 'amount_in_cents' => 1000]);
        $second = $this->postJson("/api/sales/tabs/{$split}/payments", ['method' => 'card', 'card_kind' => 'credit', 'card_brand' => 'elo', 'amount_in_cents' => 2000]);
        $removed = $this->deleteJson("/api/sales/tabs/{$split}/payments/{$first->json('payments.0.id')}");
        $over = $this->postJson("/api/sales/tabs/{$overpaid}/payments", ['method' => 'pix', 'amount_in_cents' => 5000]);
        $closings = array_map(fn (int $tabId) => $this->postJson("/api/sales/tabs/{$tabId}/close"), [$split, $unpaid, $overpaid]);

        // Assert
        $remaining = static fn ($response): int => $response->json('total_in_cents') - $response->json('paid_in_cents');
        $first->assertSuccessful()->assertJsonPath('paid_in_cents', 1000);
        $second->assertSuccessful()->assertJsonPath('paid_in_cents', 3000)->assertJsonPath('payments.*.method', ['cash', 'card']);
        $removed->assertOk()->assertJsonPath('paid_in_cents', 2000)->assertJsonPath('payments.*.method', ['card']);
        $over->assertSuccessful()->assertJsonPath('paid_in_cents', 5000);
        $this->assertSame([2500, 500, 1500, -1500], array_map($remaining, [$first, $second, $removed, $over]));
        foreach ([2000, 0, 5000] as $index => $paid) {
            $closings[$index]->assertOk()->assertJsonPath('status', 'closed')->assertJsonPath('total_in_cents', 3500)->assertJsonPath('paid_in_cents', $paid);
        }
        $this->assertSame([3500, 3500, 3500], $this->inUnit($owner, fn (): array => RevenueEntry::query()->pluck('price_in_cents')->all()));
    }

    public function test_closed_tab_refuses_changes(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openWalkIn($owner);
        $url = "/api/sales/tabs/{$tabId}";
        $payment = ['method' => 'pix', 'amount_in_cents' => 1000];
        $paymentId = $this->postJson("{$url}/payments", $payment)->assertSuccessful()->json('payments.0.id');
        $item = $this->inUnit($owner, fn (): TabItem => TabItem::query()->sole());
        $closed = $this->postJson("{$url}/close")->assertOk()->json();

        // Act
        $refusals = [
            $this->postJson("{$url}/items", ['kind' => 'product', 'ref_id' => $item->ref_id]),
            $this->deleteJson("{$url}/items/{$item->id}"),
            $this->postJson("{$url}/payments", $payment),
            $this->deleteJson("{$url}/payments/{$paymentId}"),
        ];

        // Assert
        foreach ($refusals as $refusal) {
            $refusal->assertConflict()->assertJsonPath('code', 'TAB_CLOSED');
        }
        $this->assertSame($closed, $this->getJson($url)->assertOk()->json());
    }
}

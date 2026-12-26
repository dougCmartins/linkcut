<?php

declare(strict_types=1);

namespace Domain\Sales\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Sales\Actions\StoreTabPayment;
use Domain\Sales\Actions\SummarizeCashPaymentsBySession;
use Domain\Sales\Data\StoreTabPaymentData;
use Domain\Sales\Data\TabData;
use Domain\Sales\Enums\CardBrand;
use Domain\Sales\Enums\CardKind;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabPayment;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CashSessionPaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_payments_survive_with_null_session(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;

        $tabId = app(CurrentTenant::class)->run($tenantId, function (): int {
            $tab = $this->openTab();
            TabPayment::query()->create([
                'tab_id' => $tab->id,
                'method' => PaymentMethod::Cash,
                'amount_in_cents' => 2000,
            ]);

            return (int) $tab->id;
        });

        // Act
        [$payment, $data] = app(CurrentTenant::class)->run($tenantId, function () use ($tabId): array {
            $payments = TabPayment::query()->where('tab_id', $tabId)->get();

            return [$payments->first(), TabData::fromModels(Tab::query()->findOrFail($tabId), [], $payments)];
        });

        // Assert
        $this->assertNotNull($payment);
        $this->assertNull($payment->cash_session_id);
        $this->assertSame(2000, $payment->amount_in_cents);
        $this->assertNull($data->payments[0]->cash_session_id);
    }

    public function test_sum_counts_only_cash_of_that_session(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;
        $otherTenantId = User::factory()->create()->tenant_id;

        app(CurrentTenant::class)->run($tenantId, function (): void {
            $tabId = $this->openTab()->id;
            $rows = [
                [PaymentMethod::Cash, 1500, 7],
                [PaymentMethod::Cash, 2500, 7],
                [PaymentMethod::Pix, 100, 7],
                [PaymentMethod::Card, 200, 7],
                [PaymentMethod::Cash, 300, 8],
                [PaymentMethod::Cash, 400, null],
            ];
            foreach ($rows as [$method, $amount, $sessionId]) {
                TabPayment::query()->create([
                    'tab_id' => $tabId,
                    'method' => $method,
                    'card_brand' => $method === PaymentMethod::Card ? CardBrand::cases()[0] : null,
                    'card_kind' => $method === PaymentMethod::Card ? CardKind::cases()[0] : null,
                    'amount_in_cents' => $amount,
                    'cash_session_id' => $sessionId,
                ]);
            }
        });
        app(CurrentTenant::class)->run($otherTenantId, function (): void {
            TabPayment::query()->create([
                'tab_id' => $this->openTab()->id,
                'method' => PaymentMethod::Cash,
                'amount_in_cents' => 9000,
                'cash_session_id' => 7,
            ]);
        });

        // Act
        [$summary, $empty] = app(CurrentTenant::class)->run($tenantId, fn (): array => [
            app(SummarizeCashPaymentsBySession::class)->handle(7),
            app(SummarizeCashPaymentsBySession::class)->handle(99),
        ]);

        // Assert
        $this->assertSame(4000, $summary->total_in_cents);
        $this->assertSame(2, $summary->count);
        $this->assertSame(0, $empty->total_in_cents);
        $this->assertSame(0, $empty->count);
    }

    public function test_store_tab_payment_keeps_the_given_session(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;
        $tabId = app(CurrentTenant::class)->run($tenantId, fn (): int => (int) $this->openTab()->id);

        // Act
        [$data, $stored] = app(CurrentTenant::class)->run($tenantId, function () use ($tabId): array {
            app(StoreTabPayment::class)->handle(new StoreTabPaymentData(
                tab_id: $tabId,
                method: PaymentMethod::Cash,
                amount_in_cents: 1000,
                cash_session_id: 7,
            ));
            $data = app(StoreTabPayment::class)->handle(new StoreTabPaymentData(
                tab_id: $tabId,
                method: PaymentMethod::Cash,
                amount_in_cents: 500,
            ));

            return [$data, TabPayment::query()->orderBy('id')->pluck('cash_session_id')->all()];
        });

        // Assert
        $this->assertSame([7, null], $stored);
        $this->assertSame(7, $data->payments[0]->cash_session_id);
        $this->assertNull($data->payments[1]->cash_session_id);
    }

    private function openTab(): Tab
    {
        return Tab::query()->create([
            'booking_request_id' => null,
            'staff_id' => null,
            'client_name' => 'Ana',
            'status' => TabStatus::Open,
            'date' => '2026-12-26',
        ]);
    }
}

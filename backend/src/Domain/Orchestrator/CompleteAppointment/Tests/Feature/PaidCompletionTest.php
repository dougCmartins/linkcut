<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CompleteAppointment\Tests\Feature;

use Closure;
use Domain\Cashier\Models\CashSession;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * "Concluir com pagamento" (Fase C): the completion of one touch plus the payment of what is still owed on the tab,
 * in the same transaction. The cash register is reached only through RecordTabPayment (ADR 0005, item 1).
 */
final class PaidCompletionTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    private const TODAY = '2026-10-19';

    private const TOMORROW = '2026-10-20';

    private const LOCK_MARK = '/* for update */';

    /** "Corte" R$ 50, cost R$ 6: what the fixtures book and what `complete` answers. */
    private const PRICE = 5_000;

    private const COST = 600;

    private const REVENUE_COLUMNS = ['date', 'time', 'client_name', 'service_name', 'price_in_cents', 'cost_in_cents'];

    private const COMMISSION_COLUMNS = ['staff_id', 'base_in_cents', 'percent', 'adjustments_json', 'amount_in_cents'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    /** AC50 */
    public function test_cash_completion_records_the_payment_and_reaches_the_open_cash_session(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $sessionId = $this->openSession($owner);
        $salesBefore = (int) $this->getJson('/api/cashier/current')->assertOk()->json('session.cash_sales_in_cents');

        // Act: the amount of the body is ignored, the API charges what is owed (AC53).
        $response = $this->completeWithPayment($booking->id, ['method' => 'cash', 'amount_in_cents' => 1]);

        // Assert
        $response->assertSuccessful()
            ->assertJsonPath('request.status', BookingStatus::Completed->value)
            ->assertJsonPath('price_in_cents', self::PRICE)
            ->assertJsonPath('cost_in_cents', self::COST);
        [$tab, $payment] = $this->inUnit($owner, fn (): array => [Tab::query()->sole(), TabPayment::query()->sole()]);
        $this->assertSame([TabStatus::Closed, self::PRICE], [$tab->status, (int) $tab->total_in_cents]);
        $this->assertSame(
            [$tab->id, PaymentMethod::Cash, self::PRICE, $sessionId],
            [(int) $payment->tab_id, $payment->method, (int) $payment->amount_in_cents, (int) $payment->cash_session_id],
        );
        $response->assertJsonPath('tab_id', $tab->id)->assertJsonPath('payment_id', $payment->id);
        $this->getJson('/api/cashier/current')->assertOk()
            ->assertJsonPath('session.cash_sales_in_cents', $salesBefore + self::PRICE);
        $this->assertSame([0, 0], [$salesBefore, (int) $this->sessionOf($owner)->cash_sales_in_cents]);
    }

    /**
     * AC50 and AC51: the answer and both ledger rows are the ones of the one-tap route for the same appointment.
     * The one-tap completion runs first and is rolled back, so even the time and the barber match.
     *
     * @param  list<string>  $services
     */
    #[DataProvider('ledgerFixtures')]
    public function test_ledger_rows_match_the_one_tap_completion(array $services, ?int $frozenPriceInCents): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        foreach ($services as $service) {
            $this->commissionRule($owner, $service, 500);
        }
        $booking = $this->visit($owner, $services, $frozenPriceInCents);
        $this->openSession($owner);
        $oneTap = $this->rolledBack(fn () => [
            'response' => $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful()->json(),
            'ledger' => $this->ledgerOf($booking),
        ]);

        // Act
        $response = $this->completeWithPayment($booking->id, ['method' => 'cash']);

        // Assert
        $response->assertSuccessful();
        $withPayment = $response->json();
        $this->assertSame($oneTap['ledger'], $this->ledgerOf($booking));
        $this->assertSame(
            $oneTap['response'],
            ['request' => $withPayment['request'], 'price_in_cents' => $withPayment['price_in_cents'], 'cost_in_cents' => $withPayment['cost_in_cents']],
        );
        $this->assertNotNull($withPayment['payment_id']);
    }

    /** @return array<string, array{0: list<string>, 1: ?int}> */
    public static function ledgerFixtures(): array
    {
        return [
            'one service' => [['Corte'], 5_000],
            'one service, frozen below the catalog' => [['Corte'], 4_321],
            'two services' => [['Corte', 'Barba'], 9_000],
            'two services, odd frozen price' => [['Corte', 'Barba'], 9_999],
        ];
    }

    /** AC52 */
    public function test_pix_and_card_stay_out_of_the_cash_session(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $byPix = $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
        $byCard = $this->bookingRequest($owner, self::TODAY, '16:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $this->openSession($owner);

        // Act
        $pix = $this->completeWithPayment($byPix->id, ['method' => 'pix']);
        $card = $this->completeWithPayment($byCard->id, ['method' => 'card', 'card_kind' => 'credit', 'card_brand' => 'elo']);

        // Assert
        foreach ([$pix, $card] as $response) {
            $response->assertSuccessful();
            $this->assertNotNull($response->json('payment_id'));
        }
        $payments = $this->inUnit($owner, fn () => TabPayment::query()->orderBy('id')->get());
        $this->assertSame([PaymentMethod::Pix, PaymentMethod::Card], $payments->pluck('method')->all());
        $this->assertSame([null, 'credit'], $payments->pluck('card_kind')->map(fn ($kind) => $kind?->value)->all());
        $this->assertSame([null, 'elo'], $payments->pluck('card_brand')->map(fn ($brand) => $brand?->value)->all());
        $this->assertSame([null, null], $payments->pluck('cash_session_id')->all());
        $this->assertSame([self::PRICE, self::PRICE], $payments->pluck('amount_in_cents')->map(fn ($cents): int => (int) $cents)->all());
        $this->getJson('/api/cashier/current')->assertOk()->assertJsonPath('session.cash_sales_in_cents', 0);
    }

    /**
     * AC53: the rules of the tab payment, answered as 422, and no amount in the body.
     *
     * @param  array<string, mixed>  $body
     * @param  int|null  $recordedInCents  null when the body must be refused
     * @param  string|null  $invalidField  the field the refusal points at
     */
    #[DataProvider('paymentBodies')]
    public function test_invalid_payment_is_rejected_and_nothing_changes(array $body, ?int $recordedInCents, ?string $invalidField = null): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $this->openSession($owner);

        // Act
        $response = $this->completeWithPayment($booking->id, $body);

        // Assert
        if ($recordedInCents === null) {
            $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
            $this->assertSame([$invalidField], array_keys($response->json('errors')));
            $this->assertSame([0, 0, 0, 0], $this->rowCounts($owner));
            $this->assertSame(BookingStatus::Confirmed, $this->inUnit($owner, fn () => BookingRequest::query()->sole()->status));

            return;
        }
        $response->assertSuccessful();
        $this->assertSame([1, 1, 1, 1], $this->rowCounts($owner));
        $this->assertSame($recordedInCents, $this->inUnit($owner, fn (): int => (int) TabPayment::query()->sole()->amount_in_cents));
    }

    /** @return array<string, array{0: array<string, mixed>, 1: ?int, 2?: string}> */
    public static function paymentBodies(): array
    {
        return [
            'no method' => [[], null, 'method'],
            'null method' => [['method' => null], null, 'method'],
            'unknown method' => [['method' => 'boleto'], null, 'method'],
            'card without kind' => [['method' => 'card', 'card_brand' => 'visa'], null, 'card_kind'],
            'card without brand' => [['method' => 'card', 'card_kind' => 'debit'], null, 'card_brand'],
            'card with an unknown kind' => [['method' => 'card', 'card_kind' => 'ticket', 'card_brand' => 'visa'], null, 'card_kind'],
            'card with an unknown brand' => [['method' => 'card', 'card_kind' => 'debit', 'card_brand' => 'sodexo'], null, 'card_brand'],
            'cash with a card kind' => [['method' => 'cash', 'card_kind' => 'debit'], null, 'card_kind'],
            'cash with a card brand' => [['method' => 'cash', 'card_brand' => 'visa'], null, 'card_brand'],
            'pix with a card kind' => [['method' => 'pix', 'card_kind' => 'credit'], null, 'card_kind'],
            'pix with a card brand' => [['method' => 'pix', 'card_brand' => 'amex'], null, 'card_brand'],
            'cash, amount of the body ignored' => [['method' => 'cash', 'amount_in_cents' => 1], self::PRICE],
            'card, amount of the body ignored' => [['method' => 'card', 'card_kind' => 'debit', 'card_brand' => 'visa', 'amount_in_cents' => 999_999], self::PRICE],
        ];
    }

    /** AC54 */
    public function test_cash_without_open_session_completes_anyway(): void
    {
        // Arrange: one unit never opened the register, the other closed it.
        $without = $this->barbershop('rafael');
        $closed = $this->barbershop('navalha');
        $bookings = [
            $this->bookingRequest($without, self::TODAY, '15:00', BookingStatus::Confirmed),
            $this->bookingRequest($closed, self::TODAY, '15:00', BookingStatus::Confirmed),
        ];
        $this->actingAsOwner($closed);
        $this->openSession($closed);
        $this->postJson('/api/cashier/current/close', ['counted_in_cents' => 0])->assertSuccessful();
        $sessionBefore = $this->sessionOf($closed)->toArray();

        // Act
        $this->actingAsOwner($without);
        $responses = [$this->completeWithPayment($bookings[0]->id, ['method' => 'cash'])];
        $this->actingAsOwner($closed);
        $responses[] = $this->completeWithPayment($bookings[1]->id, ['method' => 'cash']);

        // Assert
        foreach ([$without, $closed] as $index => $owner) {
            $responses[$index]->assertSuccessful()
                ->assertJsonPath('price_in_cents', self::PRICE)
                ->assertJsonPath('cost_in_cents', self::COST);
            $payment = $this->inUnit($owner, fn () => TabPayment::query()->sole());
            $this->assertSame([self::PRICE, null], [(int) $payment->amount_in_cents, $payment->cash_session_id]);
            $this->assertNotNull($responses[$index]->json('payment_id'));
        }
        $this->assertSame($sessionBefore, $this->sessionOf($closed)->toArray());
    }

    /** AC55 */
    public function test_only_the_remainder_is_recorded(): void
    {
        // Arrange: R$ 20 by pix already on the open tab of the appointment.
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $sessionId = $this->openSession($owner);
        $tabId = (int) $this->postJson("/api/sales/tabs/from-booking/{$booking->id}")->assertSuccessful()->json('id');
        $this->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'pix', 'amount_in_cents' => 2_000])->assertSuccessful();

        // Act
        $response = $this->completeWithPayment($booking->id, ['method' => 'cash']);

        // Assert
        $response->assertSuccessful()->assertJsonPath('tab_id', $tabId)->assertJsonPath('price_in_cents', self::PRICE);
        $payments = $this->inUnit($owner, fn () => TabPayment::query()->orderBy('id')->get());
        $this->assertSame([2_000, 3_000], $payments->pluck('amount_in_cents')->map(fn ($cents): int => (int) $cents)->all());
        $this->assertSame([null, $sessionId], $payments->pluck('cash_session_id')->map(fn ($id) => $id === null ? null : (int) $id)->all());
        $this->assertSame($payments->last()->id, $response->json('payment_id'));
        $this->getJson('/api/cashier/current')->assertOk()->assertJsonPath('session.cash_sales_in_cents', 3_000);
    }

    /**
     * AC55: nothing left to pay, nothing new recorded.
     *
     * @param  Closure(self, User, int): void  $prepare  what happens on the open tab before concluding
     */
    #[DataProvider('settledTabs')]
    public function test_paid_or_free_appointment_completes_without_a_new_payment(
        ?int $frozenPriceInCents,
        Closure $prepare,
        int $expectedPayments,
    ): void {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->visit($owner, ['Corte'], $frozenPriceInCents);
        $this->actingAsOwner($owner);
        $this->openSession($owner);
        $tabId = (int) $this->postJson("/api/sales/tabs/from-booking/{$booking->id}")->assertSuccessful()->json('id');
        $prepare($this, $owner, $tabId);
        $paymentsBefore = $this->inUnit($owner, fn (): array => TabPayment::query()->orderBy('id')->get()->toArray());

        // Act
        $response = $this->completeWithPayment($booking->id, ['method' => 'cash']);

        // Assert
        $response->assertSuccessful()->assertJsonPath('tab_id', $tabId)->assertJsonPath('payment_id', null);
        $this->assertCount($expectedPayments, $paymentsBefore);
        $this->assertSame($paymentsBefore, $this->inUnit($owner, fn (): array => TabPayment::query()->orderBy('id')->get()->toArray()));
        $this->assertSame(BookingStatus::Completed, $this->inUnit($owner, fn () => BookingRequest::query()->sole()->status));
    }

    /** @return array<string, array{0: ?int, 1: Closure, 2: int}> */
    public static function settledTabs(): array
    {
        $pay = static fn (int $amountInCents): Closure => static function (self $test, User $owner, int $tabId) use ($amountInCents): void {
            $test->postJson("/api/sales/tabs/{$tabId}/payments", ['method' => 'cash', 'amount_in_cents' => $amountInCents])->assertSuccessful();
        };

        return [
            'already paid in full' => [5_000, $pay(5_000), 1],
            'paid over' => [5_000, $pay(6_000), 1],
            'free appointment' => [0, static fn (): null => null, 0],
        ];
    }

    /**
     * AC56: the refusals and their order are the ones of the one-tap route, and neither route leaves anything behind.
     *
     * @param  Closure(self, User): array{0: int, 1: int, 2: ?string}  $arrange  the appointment, the status and the code
     */
    #[DataProvider('refusals')]
    public function test_refusals_match_the_one_tap_route_and_leave_nothing(Closure $arrange): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->actingAsOwner($owner);
        $this->openSession($owner);
        [$bookingId, $status, $code] = $arrange($this, $owner);
        $countsBefore = $this->rowCounts($owner);
        $sessionBefore = $this->sessionOf($owner)->toArray();

        // Act
        $oneTap = $this->postJson("/api/schedule/requests/{$bookingId}/complete");
        $withPayment = $this->completeWithPayment($bookingId, ['method' => 'cash']);

        // Assert
        foreach ([$oneTap, $withPayment] as $response) {
            $response->assertStatus($status);
            if ($code !== null) {
                $response->assertJsonPath('code', $code);
            }
        }
        $this->assertSame($countsBefore, $this->rowCounts($owner));
        $this->assertSame($sessionBefore, $this->sessionOf($owner)->toArray());
    }

    /** @return array<string, array{0: Closure}> */
    public static function refusals(): array
    {
        return [
            'another tenant' => [static function (self $test, User $owner): array {
                $other = $test->barbershop('navalha');
                $booking = $test->bookingRequest($other, self::TODAY, '15:00', BookingStatus::Confirmed);
                $test->actingAsOwner($owner);

                return [$booking->id, 404, 'BOOKING_REQUEST_NOT_FOUND'];
            }],
            'appointment of a colleague' => [static function (self $test, User $owner): array {
                [$barber] = $test->barberStaff($owner);
                $booking = $test->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
                $test->actingAsOwner($barber);

                return [$booking->id, 403, 'BOOKING_FORBIDDEN'];
            }],
            'still pending' => [static fn (self $test, User $owner): array => [
                $test->bookingRequest($owner, self::TODAY, '15:00')->id, 409, 'INVALID_STATUS_TRANSITION',
            ]],
            'of another day' => [static fn (self $test, User $owner): array => [
                $test->bookingRequest($owner, self::TOMORROW, '15:00', BookingStatus::Confirmed)->id, 409, 'INVALID_STATUS_TRANSITION',
            ]],
            'already concluded' => [static function (self $test, User $owner): array {
                $booking = $test->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
                $test->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

                return [$booking->id, 409, 'INVALID_STATUS_TRANSITION'];
            }],
            'not signed in' => [static function (self $test, User $owner): array {
                $booking = $test->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
                $test->signOut();

                return [$booking->id, 401, null];
            }],
        ];
    }

    /** AC57 */
    public function test_team_barber_completes_own_appointment_with_cash(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $booking = $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed, attributes: ['staff_id' => $staffId]);
        $this->actingAsOwner($owner);
        $sessionId = $this->openSession($owner);
        $this->actingAsOwner($barber);

        // Act
        $response = $this->completeWithPayment($booking->id, ['method' => 'cash']);

        // Assert: without see_prices the money of the answer is blanked, the ids are not (RedactMoneyForStaff).
        $response->assertSuccessful()
            ->assertJsonPath('price_in_cents', null)
            ->assertJsonPath('cost_in_cents', null)
            ->assertJsonPath('request.status', BookingStatus::Completed->value);
        [$tab, $payment] = $this->inUnit($owner, fn (): array => [Tab::query()->sole(), TabPayment::query()->sole()]);
        $response->assertJsonPath('tab_id', $tab->id)->assertJsonPath('payment_id', $payment->id);
        $this->assertSame([self::PRICE, $sessionId], [(int) $payment->amount_in_cents, (int) $payment->cash_session_id]);
        $this->assertSame(self::PRICE, $this->inUnit($owner, fn (): int => (int) RevenueEntry::query()->sole()->price_in_cents));
        $this->actingAsOwner($owner);
        $this->getJson('/api/cashier/current')->assertOk()->assertJsonPath('session.cash_sales_in_cents', self::PRICE);
    }

    /** AC58 */
    public function test_reopen_keeps_the_payment_and_completing_again_does_not_duplicate_it(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $sessionId = $this->openSession($owner);
        $paymentId = (int) $this->completeWithPayment($booking->id, ['method' => 'cash'])->assertSuccessful()->json('payment_id');
        $sessionAfterPayment = $this->sessionOf($owner)->toArray();

        // Act
        $reopened = $this->postJson("/api/schedule/requests/{$booking->id}/reopen");
        $paymentsAfterReopen = $this->paymentRows($owner);
        $again = $this->completeWithPayment($booking->id, ['method' => 'cash']);
        $oneTap = $this->postJson("/api/schedule/requests/{$booking->id}/complete");

        // Assert
        $reopened->assertSuccessful()->assertJsonPath('status', BookingStatus::Confirmed->value);
        $this->assertSame([[$paymentId, self::PRICE, $sessionId]], $paymentsAfterReopen);
        $again->assertSuccessful()->assertJsonPath('payment_id', null);
        $oneTap->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        $this->assertSame([[$paymentId, self::PRICE, $sessionId]], $this->paymentRows($owner));
        $this->assertSame([1, 1, 1, 1], $this->rowCounts($owner));
        $this->assertSame($sessionAfterPayment, $this->sessionOf($owner)->toArray());
    }

    /** AC59: appointment, then tab, then cash register (ADR 0005, item 4). */
    public function test_booking_is_locked_before_the_tab_and_the_cash_session(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $this->openSession($owner);
        $outerLevel = DB::transactionLevel();
        $grammar = DB::connection()->getQueryGrammar();

        // Act
        $locks = $this->locks($this->recordStatements(
            fn () => $this->completeWithPayment($booking->id, ['method' => 'cash'])->assertSuccessful(),
        ));

        // Assert: the three tables of the order, each one first read where ADR 0005 puts it.
        $tables = array_values(array_unique(array_column($locks, 'table')));
        $this->assertSame(
            ['booking_requests', 'tabs', 'cash_sessions'],
            array_values(array_intersect($tables, ['booking_requests', 'tabs', 'cash_sessions'])),
            'Locks taken, in order: '.implode(' | ', array_column($locks, 'table')),
        );
        // The nested Actions (payment and completion) run in savepoints of the same transaction, so the levels grow.
        $this->assertSame($outerLevel + 1, $locks[0]['level'], 'The appointment is locked in the transaction the Action opens.');
        $this->assertSame([], array_values(array_filter($locks, static fn (array $lock): bool => $lock['level'] <= $outerLevel)), 'Every lock is inside it.');
        $this->assertSame($grammar, DB::connection()->getQueryGrammar(), 'The recording left its grammar on the connection.');
    }

    /** AC59 */
    public function test_ten_calls_leave_one_payment(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $sessionId = $this->openSession($owner);

        // Act
        $statuses = [];
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $statuses[] = $this->completeWithPayment($booking->id, ['method' => 'cash'])->getStatusCode();
        }

        // Assert
        $this->assertSame([201, ...array_fill(0, 9, 409)], $statuses);
        $this->assertSame([1, 1, 1, 1], $this->rowCounts($owner));
        $this->assertSame([[$this->paymentRows($owner)[0][0], self::PRICE, $sessionId]], $this->paymentRows($owner));
        $this->getJson('/api/cashier/current')->assertOk()->assertJsonPath('session.cash_sales_in_cents', self::PRICE);
    }

    /** AC60 and G6 */
    public function test_payments_stay_in_the_booking_tenant(): void
    {
        // Arrange
        $owners = [$this->barbershop('rafael'), $this->barbershop('navalha')];
        $bookings = array_map(fn (User $owner) => $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed), $owners);
        $sessionIds = [];
        foreach ($owners as $owner) {
            $this->actingAsOwner($owner);
            $sessionIds[] = $this->openSession($owner);
        }

        // Act
        foreach ($owners as $index => $owner) {
            $this->actingAsOwner($owner);
            $this->completeWithPayment($bookings[$index]->id, ['method' => 'cash'])->assertSuccessful();
        }

        // Assert
        $this->assertNotSame($sessionIds[0], $sessionIds[1]);
        foreach ($owners as $index => $owner) {
            $this->actingAsOwner($owner);
            $payment = $this->inUnit($owner, fn () => TabPayment::query()->sole());
            $tab = $this->inUnit($owner, fn () => Tab::query()->sole());
            $this->assertSame(
                [$tab->id, $bookings[$index]->id, $sessionIds[$index], self::PRICE],
                [(int) $payment->tab_id, (int) $tab->booking_request_id, (int) $payment->cash_session_id, (int) $payment->amount_in_cents],
            );
            $this->assertSame([1, 1, 1, 1], $this->rowCounts($owner));
            $this->getJson('/api/cashier/current')->assertOk()
                ->assertJsonPath('session.id', $sessionIds[$index])
                ->assertJsonPath('session.cash_sales_in_cents', self::PRICE);
        }
    }

    /** @param array<string, mixed> $body */
    private function completeWithPayment(int $bookingId, array $body): TestResponse
    {
        return $this->postJson("/api/schedule/requests/{$bookingId}/complete-with-payment", $body);
    }

    protected function signOut(): void
    {
        $this->app['auth']->forgetGuards();
    }

    /** Confirmed appointment of today at 15:00, as CompleteParityTest books it. */
    private function visit(User $owner, array $services, ?int $frozenPriceInCents): BookingRequest
    {
        $ids = array_map(fn (string $name): int => $this->serviceId($owner, $name), $services);

        return $this->bookingRequest($owner, self::TODAY, '15:00', BookingStatus::Confirmed, attributes: [
            'service_id' => $ids[0],
            'service_ids' => $ids,
            'service_name' => implode(' + ', $services),
            'price_in_cents' => $frozenPriceInCents,
        ]);
    }

    private function commissionRule(User $owner, string $service, int $percentInTenths): void
    {
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $this->serviceId($owner, $service),
            'staff_id' => null,
            'percent' => $percentInTenths,
            'starts_on' => '2026-01-01',
        ])->assertSuccessful();
    }

    /**
     * The only revenue row and the only commission row of the appointment, as stored.
     *
     * @return array{revenue: array<string, mixed>, commission: array<string, mixed>}
     */
    private function ledgerOf(BookingRequest $booking): array
    {
        return [
            'revenue' => (array) DB::table('revenue_entries')->where('booking_request_id', $booking->id)->sole(self::REVENUE_COLUMNS),
            'commission' => (array) DB::table('commission_entries')->where('booking_request_id', $booking->id)->sole(self::COMMISSION_COLUMNS),
        ];
    }

    /** Runs the callback and undoes everything it wrote, as CompleteParityTest does with the legacy completion. */
    private function rolledBack(Closure $call): mixed
    {
        DB::beginTransaction();
        try {
            return $call();
        } finally {
            DB::rollBack();
        }
    }

    /** @param array<string, mixed> $attributes */
    private function openSession(User $owner, array $attributes = []): int
    {
        return (int) $this->inUnit($owner, fn (): int => $this->cashSession(self::TODAY, $attributes)->id);
    }

    private function sessionOf(User $owner): CashSession
    {
        return $this->inUnit($owner, fn (): CashSession => CashSession::query()->sole());
    }

    /** @return list<array{0: int, 1: int, 2: int|null}> id, amount and cash session of each payment of the unit */
    private function paymentRows(User $owner): array
    {
        return $this->inUnit($owner, fn (): array => TabPayment::query()->orderBy('id')->get()
            ->map(fn (TabPayment $payment): array => [
                (int) $payment->id,
                (int) $payment->amount_in_cents,
                $payment->cash_session_id === null ? null : (int) $payment->cash_session_id,
            ])->all());
    }

    /** @return array{0: int, 1: int, 2: int, 3: int} tabs, payments, revenue rows, commission rows of the unit */
    private function rowCounts(User $owner): array
    {
        return $this->inUnit($owner, fn (): array => [
            Tab::query()->count(), TabPayment::query()->count(), RevenueEntry::query()->count(), CommissionEntry::query()->count(),
        ]);
    }

    private function inUnit(User $owner, Closure $callback): mixed
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, $callback);
    }

    /**
     * @param  list<array{sql: string, level: int}>  $statements
     * @return list<array{table: string, level: int}> the tables read with a lock, in order
     */
    private function locks(array $statements): array
    {
        $locks = [];
        foreach ($statements as ['sql' => $sql, 'level' => $level]) {
            if (str_ends_with($sql, self::LOCK_MARK) && preg_match('/ from "(\w+)"/', $sql, $match)) {
                $locks[] = ['table' => $match[1], 'level' => $level];
            }
        }

        return $locks;
    }

    /**
     * Runs the call with a grammar that writes the lock as a comment, as TabPaymentCashierTest does: SQLite drops
     * "for update" from the SQL, so this proves which rows are asked for in which order, not that two connections wait.
     *
     * @return list<array{sql: string, level: int}> each statement and the transaction level it ran at
     */
    private function recordStatements(Closure $call): array
    {
        $connection = DB::connection();
        $grammar = $connection->getQueryGrammar();
        $connection->setQueryGrammar(new class($connection, self::LOCK_MARK) extends SQLiteGrammar
        {
            public function __construct($connection, private readonly string $lockMark)
            {
                parent::__construct($connection);
            }

            protected function compileLock(Builder $query, $value): string
            {
                return $value === true ? $this->lockMark : '';
            }
        });
        $statements = [];
        DB::listen(function (QueryExecuted $query) use (&$statements): void {
            $statements[] = ['sql' => $query->sql, 'level' => $query->connection->transactionLevel()];
        });

        try {
            $call();
        } finally {
            // The grammar and the listener belong to the connection of the whole process: never leak them to the next test.
            $connection->setQueryGrammar($grammar);
            DB::getEventDispatcher()?->forget(QueryExecuted::class);
        }

        return $statements;
    }
}

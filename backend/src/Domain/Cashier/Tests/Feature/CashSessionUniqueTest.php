<?php

declare(strict_types=1);

namespace Domain\Cashier\Tests\Feature;

use Domain\Cashier\Actions\OpenCashSession;
use Domain\Cashier\Data\OpenCashSessionData;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Exceptions\CashSessionAlreadyOpenException;
use Domain\Cashier\Models\CashSession;
use Domain\Identity\Models\User;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** One open cash session per tenant, held by the database and not only by the Action. */
final class CashSessionUniqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_refuses_two_open_sessions_of_a_tenant(): void
    {
        // Arrange
        $tenantId = User::factory()->create()->tenant_id;

        app(CurrentTenant::class)->run($tenantId, function (): void {
            $this->insertSession(CashSessionStatus::Open);
            $violation = null;

            // Act
            try {
                $this->insertSession(CashSessionStatus::Open);
            } catch (UniqueConstraintViolationException $exception) {
                $violation = $exception;
            }

            // Assert
            $this->assertNotNull($violation);
            $this->assertSame(1, CashSession::query()->count());
        });
    }

    public function test_closed_sessions_pile_up_and_another_tenant_opens(): void
    {
        // Arrange
        $tenantA = User::factory()->create()->tenant_id;
        $tenantB = User::factory()->create()->tenant_id;
        $count = static fn (): array => [CashSession::query()->count(), CashSession::query()->open()->count()];

        // Act
        $ofA = app(CurrentTenant::class)->run($tenantA, function () use ($count): array {
            for ($closed = 0; $closed < 3; $closed++) {
                $this->insertSession(CashSessionStatus::Closed);
            }
            $this->insertSession(CashSessionStatus::Open);

            return $count();
        });
        $ofB = app(CurrentTenant::class)->run($tenantB, function () use ($count): array {
            $this->insertSession(CashSessionStatus::Open);

            return $count();
        });

        // Assert
        $this->assertSame([4, 1], $ofA);
        $this->assertSame([1, 1], $ofB);
    }

    public function test_opening_with_an_open_session_is_refused(): void
    {
        // Arrange
        $user = User::factory()->create();

        app(CurrentTenant::class)->run($user->tenant_id, function () use ($user): void {
            $open = fn () => app(OpenCashSession::class)->handle(new OpenCashSessionData(opening_in_cents: 5_000), '2026-12-26', $user->id);
            $first = $open();
            $refusal = null;

            // Act
            try {
                $open();
            } catch (CashSessionAlreadyOpenException $exception) {
                $refusal = $exception;
            }

            // Assert
            $this->assertNotNull($refusal);
            $this->assertSame(['CASH_SESSION_ALREADY_OPEN', 409], [$refusal->getErrorCode(), $refusal->getHttpStatus()]);
            $this->assertSame($first->id, CashSession::query()->sole()->id);
        });
    }

    private function insertSession(CashSessionStatus $status): CashSession
    {
        return CashSession::query()->create([
            'status' => $status,
            'open_guard' => $status === CashSessionStatus::Open ? 1 : null,
            'business_date' => '2026-12-26',
            'opening_in_cents' => 0,
            'opened_at' => now(),
            'opened_by' => 1,
        ]);
    }
}

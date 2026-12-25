<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Tab\Tests\Feature;

use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Tab\Actions\CloseTab;
use Domain\Orchestrator\Tab\Actions\OpenTabForBooking;
use Domain\Orchestrator\Tab\Data\ClosedTabData;
use Domain\Sales\Data\TabIdData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Closing the same tab again never duplicates the ledger, and the tab row is locked while it closes. */
final class CloseTabConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const LOCK_MARK = '/* for update */';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('18:00');
    }

    public function test_ten_closings_write_one_row_each(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openTab($owner);

        // Act
        $results = [];
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $results[] = $this->close($owner, $tabId);
        }

        // Assert
        $this->assertSame([false, ...array_fill(0, 9, true)], array_map(static fn (ClosedTabData $result): bool => $result->already_closed, $results));
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($tabId): void {
            $revenue = RevenueEntry::query()->sole();
            $this->assertSame([$tabId, 5000], [$revenue->tab_id, $revenue->price_in_cents]);
            $this->assertSame($tabId, CommissionEntry::query()->sole()->tab_id);
        });
    }

    /**
     * SQLite has no row locks and drops "for update" from the SQL, so the grammar writes it as a comment here:
     * this proves CloseTab asks for the lock, not that two connections wait for each other (that needs MySQL).
     */
    public function test_close_reads_the_tab_with_a_lock(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $tabId = $this->openTab($owner);
        $connection = DB::connection();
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
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        // Act
        $this->close($owner, $tabId);

        // Assert
        $statements = array_column($connection->getQueryLog(), 'query');
        $onTabs = array_values(array_filter($statements, static fn (string $sql): bool => (bool) preg_match('/^(select .* from|update) "tabs"/', $sql)));
        $this->assertSame($onTabs[0], $statements[0], 'The locked read of the tab comes before everything else.');
        $this->assertStringStartsWith('select', $onTabs[0]);
        $this->assertStringEndsWith(self::LOCK_MARK, $onTabs[0]);
        $this->assertStringContainsString('"tabs"."tenant_id" = ?', $onTabs[0]);
        $this->assertCount(2, $onTabs, 'One locked read and one update.');
        $this->assertStringStartsWith('update', $onTabs[1]);
        $this->assertStringContainsString('"tabs"."tenant_id" = ?', $onTabs[1]);
    }

    private function openTab(User $owner): int
    {
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);

        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn (): int => app(OpenTabForBooking::class)->handle(new BookingRequestIdData(id: $booking->id))->id,
        );
    }

    private function close(User $owner, int $tabId): ClosedTabData
    {
        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn (): ClosedTabData => app(CloseTab::class)->handle(new TabIdData(id: $tabId)),
        );
    }
}

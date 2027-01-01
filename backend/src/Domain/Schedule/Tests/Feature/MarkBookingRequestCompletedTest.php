<?php

declare(strict_types=1);

namespace Domain\Schedule\Tests\Feature;

use Closure;
use Domain\Identity\Models\User;
use Domain\Schedule\Actions\AcceptBookingRequest;
use Domain\Schedule\Actions\CancelBookingRequest;
use Domain\Schedule\Actions\MarkBookingRequestCompleted;
use Domain\Schedule\Data\BookingRequestData;
use Domain\Schedule\Data\BookingRequestIdData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Exceptions\BookingRequestNotFoundException;
use Domain\Schedule\Exceptions\InvalidStatusTransitionException;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Concluding an appointment: only a confirmed one of today, and the appointment is read a single time,
 * on the row the status change already locks.
 */
final class MarkBookingRequestCompletedTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const LOCK_MARK = '/* for update */';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
    }

    public function test_a_confirmed_appointment_of_today_is_completed(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);

        // Act
        $result = $this->complete($owner, (int) $booking->id);

        // Assert
        $this->assertSame(BookingStatus::Completed, $result->status);
        $this->assertSame((int) $booking->id, $result->id);
        $this->assertSame('2026-10-19', $result->date);
        $this->assertSame('15:00', $result->starts_at);
        $this->assertSame('15:45', $result->ends_at);
        $this->assertSame($booking->service_name, $result->service_name);
        $this->assertSame((int) $booking->staff_id, $result->staff_id);
        $stored = $this->reload($owner, (int) $booking->id);
        $this->assertSame(BookingStatus::Completed, $stored->status);
        $this->assertNotNull($stored->completed_at);
    }

    public function test_an_appointment_of_another_day_is_refused_and_nothing_changes(): void
    {
        // Arrange: one appointment tomorrow and one yesterday, both confirmed.
        $owner = $this->barbershop();
        $tomorrow = $this->bookingRequest($owner, '2026-10-20', '15:00', BookingStatus::Confirmed);
        $yesterday = $this->bookingRequest($owner, '2026-10-18', '15:00', BookingStatus::Confirmed);

        // Act + Assert
        foreach ([$tomorrow, $yesterday] as $booking) {
            $id = (int) $booking->id;
            try {
                $this->complete($owner, $id);
                $this->fail("The appointment of {$booking->date} should have been refused");
            } catch (InvalidStatusTransitionException $exception) {
                $this->assertSame('INVALID_STATUS_TRANSITION', $exception->getErrorCode());
            }

            $stored = $this->reload($owner, $id);
            $this->assertSame(BookingStatus::Confirmed, $stored->status, "Status of {$booking->date} changed");
            $this->assertNull($stored->completed_at, "completed_at of {$booking->date} was written");
        }
    }

    public function test_an_appointment_that_is_not_confirmed_is_refused(): void
    {
        // Arrange: pending, already completed and cancelled, all of today.
        $owner = $this->barbershop();
        $bookings = [
            $this->bookingRequest($owner, '2026-10-19', '11:00', BookingStatus::Pending),
            $this->bookingRequest($owner, '2026-10-19', '12:00', BookingStatus::Completed),
            $this->bookingRequest($owner, '2026-10-19', '13:00', BookingStatus::Cancelled),
        ];

        // Act + Assert
        foreach ($bookings as $booking) {
            $id = (int) $booking->id;
            $before = $this->reload($owner, $id);
            try {
                $this->complete($owner, $id);
                $this->fail("The {$booking->status->value} appointment should have been refused");
            } catch (InvalidStatusTransitionException $exception) {
                $this->assertSame(409, $exception->getHttpStatus());
            }

            $stored = $this->reload($owner, $id);
            $this->assertSame($before->status, $stored->status);
            $this->assertSame($before->completed_at?->toDateTimeString(), $stored->completed_at?->toDateTimeString());
        }
    }

    /** Both checks failing at once: the refusal is the same one and still nothing is written. */
    public function test_an_appointment_of_another_day_that_is_not_confirmed_is_refused(): void
    {
        // Arrange: pending and cancelled, both of tomorrow.
        $owner = $this->barbershop();
        $bookings = [
            $this->bookingRequest($owner, '2026-10-20', '11:00', BookingStatus::Pending),
            $this->bookingRequest($owner, '2026-10-20', '12:00', BookingStatus::Cancelled),
        ];

        // Act + Assert
        foreach ($bookings as $booking) {
            $id = (int) $booking->id;
            $before = $this->reload($owner, $id);
            try {
                $this->complete($owner, $id);
                $this->fail("The {$booking->status->value} appointment of {$booking->date} should have been refused");
            } catch (InvalidStatusTransitionException $exception) {
                $this->assertSame('INVALID_STATUS_TRANSITION', $exception->getErrorCode());
                $this->assertSame(409, $exception->getHttpStatus());
            }

            $stored = $this->reload($owner, $id);
            $this->assertSame($before->status, $stored->status, "Status of the {$booking->status->value} appointment of {$booking->date} changed");
            $this->assertSame($before->completed_at?->toDateTimeString(), $stored->completed_at?->toDateTimeString(), "completed_at of {$booking->date} was written");
        }
    }

    public function test_a_missing_or_foreign_appointment_is_not_found(): void
    {
        // Arrange: a confirmed appointment of today in another barbershop.
        $owner = $this->barbershop();
        $other = $this->barbershop('navalha');
        $foreign = $this->bookingRequest($other, '2026-10-19', '15:00', BookingStatus::Confirmed);

        // Act + Assert
        foreach ([999_999, (int) $foreign->id] as $id) {
            try {
                $this->complete($owner, $id);
                $this->fail("The appointment {$id} should not have been found");
            } catch (BookingRequestNotFoundException $exception) {
                $this->assertSame('BOOKING_REQUEST_NOT_FOUND', $exception->getErrorCode());
            }
        }

        $this->assertSame(BookingStatus::Confirmed, $this->reload($other, (int) $foreign->id)->status);
    }

    /** ACN17: the appointment is read once, with the lock, and written once, both inside the transaction of the Action. */
    public function test_completing_reads_the_appointment_once_with_the_lock(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $outerLevel = DB::transactionLevel();

        // Act
        $statements = $this->recordStatements(fn () => $this->complete($owner, (int) $booking->id));

        // Assert
        $selects = array_values(array_filter(
            $statements,
            static fn (array $statement): bool => str_starts_with($statement['sql'], 'select') && str_contains($statement['sql'], 'from "booking_requests"'),
        ));
        $updates = array_values(array_filter(
            $statements,
            static fn (array $statement): bool => str_starts_with($statement['sql'], 'update "booking_requests"'),
        ));
        $this->assertSame(1, count($selects), 'Reads of booking_requests: '.implode(' | ', array_column($selects, 'sql')));
        $this->assertStringEndsWith(self::LOCK_MARK, $selects[0]['sql'], 'The only read of booking_requests is not locked');
        $this->assertSame(1, count($updates), 'Writes on booking_requests: '.implode(' | ', array_column($updates, 'sql')));
        // The lock only holds inside a transaction: the locked read and the check before the update have to run below the test's own level.
        $this->assertSame(
            [$outerLevel + 1, $outerLevel + 1],
            [$selects[0]['level'], $updates[0]['level']],
            'The locked read and the update do not run inside the transaction of the Action',
        );
    }

    /** ACN19: accepting and cancelling never look at the date. */
    public function test_other_status_changes_do_not_check_the_date(): void
    {
        // Arrange: a pending and a confirmed appointment, both of tomorrow.
        $owner = $this->barbershop();
        $pending = $this->bookingRequest($owner, '2026-10-20', '15:00', BookingStatus::Pending);
        $confirmed = $this->bookingRequest($owner, '2026-10-20', '16:00', BookingStatus::Confirmed);

        // Act
        [$accepted, $cancelled] = app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => [
            app(AcceptBookingRequest::class)->handle(new BookingRequestIdData(id: (int) $pending->id)),
            app(CancelBookingRequest::class)->handle(new BookingRequestIdData(id: (int) $confirmed->id), BookingStatus::Confirmed),
        ]);

        // Assert
        $this->assertSame(BookingStatus::Confirmed, $accepted->status);
        $this->assertSame(BookingStatus::Cancelled, $cancelled->status);
        $this->assertSame(BookingStatus::Confirmed, $this->reload($owner, (int) $pending->id)->status);
        $this->assertSame(BookingStatus::Cancelled, $this->reload($owner, (int) $confirmed->id)->status);
    }

    private function complete(User $owner, int $id): BookingRequestData
    {
        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn () => app(MarkBookingRequestCompleted::class)->handle(new BookingRequestIdData(id: $id)),
        );
    }

    private function reload(User $owner, int $id): BookingRequest
    {
        return app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn (): BookingRequest => BookingRequest::query()->findOrFail($id),
        );
    }

    /**
     * Runs the call with a grammar that writes the lock as a comment.
     *
     * @return list<array{sql: string, level: int}> each statement and the transaction level it ran at
     */
    private function recordStatements(Closure $call): array
    {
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
        $statements = [];
        DB::listen(function (QueryExecuted $query) use (&$statements): void {
            $statements[] = ['sql' => $query->sql, 'level' => $query->connection->transactionLevel()];
        });
        $call();
        DB::getEventDispatcher()?->forget(QueryExecuted::class);

        return $statements;
    }
}

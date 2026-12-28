<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Cashier\Tests\Feature;

use Carbon\CarbonImmutable;
use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Models\CashMovement;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CashMovementReportTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;

    private const PERIOD = '/api/cashier/movements?from=2026-12-20&to=2026-12-26';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00:00', 'America/Sao_Paulo'));
    }

    public function test_report_filters_by_period_and_kind_with_totals(): void
    {
        // Arrange — the movement on the 27th and the one on the 19th are just outside the period
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $ids = app(CurrentTenant::class)->run($owner->tenant_id, function () use ($staffId): array {
            $sessionId = $this->cashSession('2026-12-19')->id;
            $this->movement($sessionId, CashMovementKind::Supply, 9_000, '2026-12-19');
            $lastDay = $this->movement($sessionId, CashMovementKind::Supply, 700, '2026-12-26');
            $firstDay = $this->movement($sessionId, CashMovementKind::Supply, 300, '2026-12-20');
            $advance = $this->movement($sessionId, CashMovementKind::Advance, 150, '2026-12-22', $staffId);
            $this->movement($sessionId, CashMovementKind::Withdrawal, 8_000, '2026-12-27');

            return compact('lastDay', 'advance', 'firstDay');
        });
        $this->actingAsOwner($owner);
        $totals = [
            ['kind' => 'supply', 'total_in_cents' => 1_000],
            ['kind' => 'withdrawal', 'total_in_cents' => 0],
            ['kind' => 'expense', 'total_in_cents' => 0],
            ['kind' => 'advance', 'total_in_cents' => 150],
        ];

        // Act
        $all = $this->getJson(self::PERIOD);
        $supplies = $this->getJson(self::PERIOD.'&kind=supply');
        $unknownKind = $this->getJson(self::PERIOD.'&kind=tip');

        // Assert — the totals cover every kind of the period, whatever the filter
        $all->assertSuccessful()
            ->assertJsonPath('totals', $totals)
            ->assertJsonPath('next_cursor', null)
            ->assertJsonPath('items.1.staff_id', $staffId)
            ->assertJsonPath('items.1.staff_name', 'Barber')
            ->assertJsonPath('items.1.occurred_on', '2026-12-22');
        $this->assertSame(array_values($ids), array_column($all->json('items'), 'id'));
        $supplies->assertSuccessful()->assertJsonPath('totals', $totals);
        $this->assertSame([$ids['lastDay'], $ids['firstDay']], array_column($supplies->json('items'), 'id'));
        $unknownKind->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(['kind'], array_keys($unknownKind->json('errors')));
    }

    public function test_report_is_sliced_and_totals_cover_the_whole_period(): void
    {
        // Arrange — 51 movements over the days of the period; the ids do not follow the dates
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $sessionId = $this->cashSession('2026-12-20')->id;
            foreach (range(0, 50) as $index) {
                $this->movement($sessionId, CashMovementKind::Supply, 100, CarbonImmutable::parse('2026-12-20')->addDays($index % 7)->toDateString());
            }
        });
        $this->actingAsOwner($owner);

        // Act
        $first = $this->getJson(self::PERIOD);
        $second = $this->getJson(self::PERIOD.'&cursor='.urlencode((string) $first->json('next_cursor')));

        // Assert
        $first->assertSuccessful()
            ->assertJsonCount(50, 'items')
            ->assertJsonPath('totals.0', ['kind' => 'supply', 'total_in_cents' => 5_100]);
        $second->assertSuccessful()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('totals', null)
            ->assertJsonPath('next_cursor', null);
        $listed = array_column([...$first->json('items'), ...$second->json('items')], 'id');
        $expected = app(CurrentTenant::class)->run($owner->tenant_id, static fn (): array => CashMovement::query()
            ->orderByDesc('occurred_on')->orderByDesc('id')->pluck('id')->all());
        $this->assertSame($expected, $listed);
    }

    public function test_second_slice_keeps_the_kind(): void
    {
        // Arrange — 51 supplies, each followed by a withdrawal of the same day
        $owner = $this->barbershop();
        app(CurrentTenant::class)->run($owner->tenant_id, function (): void {
            $sessionId = $this->cashSession('2026-12-20')->id;
            foreach (range(0, 50) as $index) {
                $day = CarbonImmutable::parse('2026-12-20')->addDays($index % 7)->toDateString();
                $this->movement($sessionId, CashMovementKind::Supply, 100, $day);
                $this->movement($sessionId, CashMovementKind::Withdrawal, 50, $day);
            }
        });
        $this->actingAsOwner($owner);

        // Act
        $first = $this->getJson(self::PERIOD.'&kind=supply');
        $second = $this->getJson(self::PERIOD.'&kind=supply&cursor='.urlencode((string) $first->json('next_cursor')));

        // Assert
        $first->assertSuccessful()->assertJsonCount(50, 'items');
        $second->assertSuccessful()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('totals', null)
            ->assertJsonPath('next_cursor', null);
        $listed = array_column([...$first->json('items'), ...$second->json('items')], 'id');
        $expected = app(CurrentTenant::class)->run($owner->tenant_id, static fn (): array => CashMovement::query()
            ->where('kind', CashMovementKind::Supply)->orderByDesc('occurred_on')->orderByDesc('id')->pluck('id')->all());
        $this->assertSame($expected, $listed);
    }

    #[DataProvider('forgedCursors')]
    public function test_forged_cursor_is_rejected(string $cursor): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $response = $this->getJson(self::PERIOD.'&cursor='.urlencode($cursor));

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(['cursor'], array_keys($response->json('errors')));
    }

    public function test_cursor_sent_as_an_array_is_rejected(): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $response = $this->getJson(self::PERIOD.'&cursor[]=e30');

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(['cursor'], array_keys($response->json('errors')));
    }

    /** @return array<string, array{0: string}> */
    public static function forgedCursors(): array
    {
        $encode = static fn (mixed $parameters): string => rtrim(strtr(base64_encode((string) json_encode($parameters)), '+/', '-_'), '=');
        $valid = ['occurred_on' => '2026-12-20', 'id' => 1, '_pointsToNextItems' => true];

        return [
            'empty object' => ['e30'],
            'not base64 json' => ['banana'],
            'json that is not an object' => [$encode(1)],
            'column of the other list' => [$encode(['business_date' => '2026-12-20', 'id' => 1, '_pointsToNextItems' => true])],
            'without id' => [$encode(['occurred_on' => '2026-12-20', '_pointsToNextItems' => true])],
            'without direction' => [$encode(['occurred_on' => '2026-12-20', 'id' => 1])],
            'backwards' => [$encode([...$valid, '_pointsToNextItems' => false])],
            'invalid date' => [$encode([...$valid, 'occurred_on' => '2026-02-30'])],
            'date with a null byte' => [$encode([...$valid, 'occurred_on' => "2026-12-20\0"])],
            'date as array' => [$encode([...$valid, 'occurred_on' => ['2026-12-20']])],
            'id as text' => [$encode([...$valid, 'id' => '1 or 1=1'])],
            'id zero' => [$encode([...$valid, 'id' => 0])],
            'negative id' => [$encode([...$valid, 'id' => -1])],
            'huge id' => [rtrim(strtr(base64_encode('{"occurred_on":"2026-12-20","id":99999999999999999999,"_pointsToNextItems":true}'), '+/', '-_'), '=')],
            'date before the period' => [$encode([...$valid, 'occurred_on' => '2026-11-30'])],
            'date after the period' => [$encode([...$valid, 'occurred_on' => '2099-01-01'])],
        ];
    }

    #[DataProvider('invalidPeriods')]
    public function test_period_above_one_year_is_rejected(string $from, string $to): void
    {
        // Arrange
        $this->actingAsOwner($this->barbershop());

        // Act
        $response = $this->getJson("/api/cashier/movements?from={$from}&to={$to}");

        // Assert
        $response->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(['to'], array_keys($response->json('errors')));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function invalidPeriods(): array
    {
        return [
            '367 days' => ['2025-01-01', '2026-01-03'],
            'from after to' => ['2026-12-02', '2026-12-01'],
            'invalid date' => ['2026-12-01', '2026-13-40'],
        ];
    }

    private function movement(int $sessionId, CashMovementKind $kind, int $amountInCents, string $occurredOn, ?int $staffId = null): int
    {
        return (int) CashMovement::query()->create([
            'cash_session_id' => $sessionId,
            'kind' => $kind,
            'amount_in_cents' => $amountInCents,
            'staff_id' => $staffId,
            'occurred_on' => $occurredOn,
            'created_by' => 1,
        ])->id;
    }
}

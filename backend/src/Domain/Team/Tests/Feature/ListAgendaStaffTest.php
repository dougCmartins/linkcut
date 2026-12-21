<?php

declare(strict_types=1);

namespace Domain\Team\Tests\Feature;

use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Actions\ListAgendaStaff;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The columns of the agenda grid (docs/planos/agenda-em-grade T2b): who works on the day, plus who has a booking. */
final class ListAgendaStaffTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    private const DAY = '2026-10-21';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
    }

    public function test_lists_the_active_staff_of_the_unit(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $barberA] = $this->barberStaff($owner);
        [, $barberB] = $this->barberStaff($owner);
        $inactive = $this->staff($owner, 'Inactive', active: false);

        // Act
        $columns = $this->columns($owner, self::DAY);

        // Assert
        $this->assertSame([$this->ownerStaffId($owner), $barberA, $barberB], array_column($columns, 'id'));
        $this->assertNotContains($inactive, array_column($columns, 'id'));
        $this->assertSame([true, true, true], array_column($columns, 'works_on_day'));
    }

    /** @param  callable(self, User): string  $arrange returns the name of the barber under test */
    #[DataProvider('days')]
    public function test_follows_who_works_on_the_day(callable $arrange, bool $expectedAsColumn): void
    {
        // Arrange
        $owner = $this->barbershop();
        $name = $arrange($this, $owner);

        // Act
        $names = array_column($this->columns($owner, self::DAY), 'name');

        // Assert
        $this->assertSame($expectedAsColumn, in_array($name, $names, true));
    }

    /** @return array<string, array{0: callable(self, User): string, 1: bool}> */
    public static function days(): array
    {
        return [
            'active barber' => [fn (self $t, User $o) => $t->named($o), true],
            'borrowed whose loan ends after the day' => [fn (self $t, User $o) => $t->borrowed($o, '2026-10-25'), true],
            'lent out and back before the day' => [fn (self $t, User $o) => $t->lentOut($o, '2026-10-20'), true],
            'borrowed whose loan ends before the day' => [fn (self $t, User $o) => $t->borrowed($o, '2026-10-20'), false],
            'origin row during the loan' => [fn (self $t, User $o) => $t->lentOut($o, '2026-10-25'), false],
            'deactivated' => [fn (self $t, User $o) => $t->named($o, active: false), false],
            'removed' => [fn (self $t, User $o) => $t->named($o, active: false, removed: true), false],
        ];
    }

    public function test_extra_ids_come_flagged_as_not_working(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $deactivated = $this->staff($owner, 'Deactivated', active: false);
        $removed = $this->staff($owner, 'Removed', active: false, removed: true);
        $ownerStaff = $this->ownerStaffId($owner);
        $destination = $this->staff($this->barbershop('navalha'), 'Destination');
        $backBefore = $this->staff($owner, 'Back before', active: false);
        $this->loan($owner, $backBefore, $destination, '2026-10-20');
        $lentDuring = $this->staff($owner, 'Lent during', active: false);
        $this->loan($owner, $lentDuring, $destination, '2026-10-25');

        // Act
        $columns = $this->columns($owner, self::DAY, [$deactivated, $removed, $ownerStaff, $backBefore, $lentDuring]);

        // Assert
        $byId = array_column($columns, 'works_on_day', 'id');
        $this->assertSame(
            [$ownerStaff => true, $deactivated => false, $removed => false, $backBefore => true, $lentDuring => false],
            $byId,
        );
    }

    public function test_never_returns_another_tenant_staff(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('navalha');
        $foreign = $this->staff($other, 'Foreign');

        // Act
        $columns = $this->columns($owner, self::DAY, [$foreign]);

        // Assert
        $this->assertSame([$this->ownerStaffId($owner)], array_column($columns, 'id'));
    }

    public function test_takes_one_query_whatever_the_staff_count(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $ownerStaff = $this->ownerStaffId($owner);
        $forOne = $this->countQueries(fn () => $this->columns($owner, self::DAY, [$ownerStaff]));
        foreach (range(1, 4) as $index) {
            $this->staff($owner, "Barber {$index}");
        }
        $extras = [$this->staff($owner, 'Off', active: false), $this->staff($owner, 'Gone', active: false, removed: true)];

        // Act
        $forSix = $this->countQueries(fn () => $this->columns($owner, self::DAY, $extras));

        // Assert
        $this->assertSame(1, $forOne);
        $this->assertSame(1, $forSix);
    }

    /**
     * @param  list<int>  $alsoIds
     * @return list<array{id: int, name: string, user_id: int|null, works_on_day: bool}>
     */
    private function columns(User $owner, string $date, array $alsoIds = []): array
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn () => array_map(
            fn ($data) => $data->toArray(),
            app(ListAgendaStaff::class)->handle($date, $alsoIds),
        ));
    }

    public function staff(User $owner, string $name, bool $active = true, bool $removed = false): int
    {
        return (int) app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->create([
            'user_id' => null,
            'name' => $name,
            'active' => $active,
            'removed_at' => $removed ? now() : null,
        ])->id);
    }

    public function named(User $owner, bool $active = true, bool $removed = false): string
    {
        $this->staff($owner, 'X', $active, $removed);

        return 'X';
    }

    /** A barber of this unit received on loan from another unit, until `$endsOn`. */
    public function borrowed(User $owner, string $endsOn): string
    {
        $origin = $this->staff($this->barbershop('navalha'), 'Origin');
        $this->loan($owner, $origin, $this->staff($owner, 'X'), $endsOn);

        return 'X';
    }

    /** A barber of this unit lent to another unit, until `$endsOn`; the origin row is switched off. */
    public function lentOut(User $owner, string $endsOn): string
    {
        $destination = $this->staff($this->barbershop('navalha'), 'Destination');
        $this->loan($owner, $this->staff($owner, 'X', active: false), $destination, $endsOn);

        return 'X';
    }

    private function loan(User $owner, int $fromStaffId, int $toStaffId, string $endsOn): void
    {
        DB::table('staff_moves')->insert([
            'organization_id' => Tenant::query()->whereKey($owner->tenant_id)->value('organization_id'),
            'user_id' => $owner->id, 'from_staff_id' => $fromStaffId, 'to_staff_id' => $toStaffId,
            'kind' => 'loan', 'status' => 'active', 'starts_on' => '2026-10-19', 'ends_on' => $endsOn,
            'created_by' => $owner->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function countQueries(callable $callback): int
    {
        $count = 0;
        DB::listen(function () use (&$count): void {
            $count++;
        });
        $callback();

        return $count;
    }
}

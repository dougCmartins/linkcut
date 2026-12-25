<?php

declare(strict_types=1);

namespace Domain\Sales\Tests\Feature;

use Domain\Client\Models\Client;
use Domain\Identity\Models\User;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Schedule\Actions\AnonymizeClientBookings;
use Domain\Schedule\Data\ClientBookingsQueryData;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** B-0029: tabs of accounts deleted before the tabs were anonymized. */
final class AnonymizeDeletedClientTabsMigrationTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    public function test_only_the_tab_of_an_anonymized_appointment_loses_the_name(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $deletedTabId = $this->tabOfDeletedClient($owner);
        $this->tab($owner, $this->bookingId($owner, '11:00'), 'Ana Souza');
        $this->tab($owner, $this->bookingId($owner, '12:00', ['client_name' => 'Cliente removido']), 'Bia Lima');
        $this->tab($owner, null, 'Caio Reis');
        $this->tab($owner, null, null);
        $before = $this->rows();

        // Act
        $this->migration()->up();

        // Assert
        $expected = $before;
        $expected[$deletedTabId]['client_name'] = 'Cliente removido';
        $this->assertSame('Ana Souza', $before[$deletedTabId]['client_name']);
        $this->assertSame($expected, $this->rows());
    }

    public function test_running_twice_or_rolling_back_changes_nothing_more(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->tabOfDeletedClient($owner);
        $this->migration()->up();
        $afterFirst = $this->rows();

        // Act
        $this->migration()->up();
        $afterSecond = $this->rows();
        $this->migration()->down();

        // Assert
        $this->assertSame($afterFirst, $afterSecond);
        $this->assertSame($afterFirst, $this->rows());
    }

    /** The state B-0029 left behind: the appointment went through the real anonymization, the tab did not. */
    private function tabOfDeletedClient(User $owner): int
    {
        $client = Client::factory()->create();
        $bookingId = $this->bookingId($owner, '10:00', ['client_id' => $client->id, 'client_email' => $client->email, 'client_distance_meters' => 900]);
        $tabId = $this->tab($owner, $bookingId, 'Ana Souza');
        app(AnonymizeClientBookings::class)->handle(new ClientBookingsQueryData(client_id: $client->id, email: $client->email));

        return $tabId;
    }

    /** @param array<string, mixed> $attributes */
    private function bookingId(User $owner, string $startsAt, array $attributes = []): int
    {
        return $this->bookingRequest($owner, '2026-10-12', $startsAt, BookingStatus::Completed, attributes: $attributes)->id;
    }

    private function tab(User $owner, ?int $bookingId, ?string $clientName): int
    {
        return app(CurrentTenant::class)->run($owner->tenant_id, fn (): int => Tab::query()->create([
            'booking_request_id' => $bookingId,
            'client_name' => $clientName,
            'status' => TabStatus::Closed,
            'date' => '2026-10-12',
            'subtotal_in_cents' => 5000,
            'total_in_cents' => 5000,
        ])->id);
    }

    /** @return array<int, array<string, mixed>> every column of every tab, by id */
    private function rows(): array
    {
        return DB::table('tabs')->orderBy('id')->get()->mapWithKeys(static fn (object $row): array => [$row->id => (array) $row])->all();
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_25_100000_anonymize_tabs_of_deleted_clients.php');
    }
}

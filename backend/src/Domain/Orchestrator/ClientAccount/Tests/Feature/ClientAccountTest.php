<?php

declare(strict_types=1);

namespace Domain\Orchestrator\ClientAccount\Tests\Feature;

use Domain\Client\Models\Client;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Models\User;
use Domain\Sales\Models\Tab;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** "Minha conta": name and WhatsApp, password, e-mail reminders and deleting the account (LGPD). */
final class ClientAccountTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparePassport();
    }

    public function test_the_client_changes_name_and_whatsapp(): void
    {
        // Arrange
        $client = $this->signedInClient();

        // Act
        $response = $this->patchJson('/api/client/me', ['name' => '  Ana Lima ', 'phone' => '+55 (11) 98888-7777']);

        // Assert
        $response->assertOk()->assertJsonPath('name', 'Ana Lima')->assertJsonPath('phone', '11988887777');
        $this->assertSame('11988887777', $client->refresh()->phone);
    }

    public function test_a_whatsapp_with_too_few_digits_is_refused(): void
    {
        // Arrange
        $this->signedInClient();

        // Act
        $response = $this->patchJson('/api/client/me', ['name' => 'Ana', 'phone' => '(11) 9888-77']);

        // Assert
        $response->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED')->assertJsonValidationErrors('phone');
    }

    public function test_the_password_changes_only_with_the_current_one(): void
    {
        // Arrange
        $client = $this->signedInClient();

        // Act
        $wrong = $this->putJson('/api/client/me/password', ['current_password' => 'errada123', 'password' => 'novasenha1']);
        $right = $this->putJson('/api/client/me/password', ['current_password' => 'segredo123', 'password' => 'novasenha1']);

        // Assert
        $wrong->assertUnprocessable();
        $right->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);
        $this->assertTrue(Hash::check('novasenha1', $client->refresh()->password));
    }

    public function test_the_client_turns_the_e_mail_reminders_off_and_on_again(): void
    {
        // Arrange
        $client = $this->signedInClient();

        // Act
        $off = $this->putJson('/api/client/me/emails', ['enabled' => false]);
        $offAt = $client->refresh()->emails_opted_out_at;
        $on = $this->putJson('/api/client/me/emails', ['enabled' => true]);

        // Assert
        $off->assertOk()->assertJsonPath('emails_enabled', false);
        $this->assertNotNull($offAt);
        $on->assertOk()->assertJsonPath('emails_enabled', true);
        $this->assertNull($client->refresh()->emails_opted_out_at);
    }

    public function test_deleting_the_account_removes_the_personal_data_from_every_barbershop(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $client = $this->signedInClient();
        $booking = $this->bookingRequest($owner, '2026-10-12', '10:00', BookingStatus::Completed, attributes: [
            'client_id' => $client->id, 'client_email' => $client->email,
        ]);
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => RevenueEntry::query()->create([
            'booking_request_id' => $booking->id, 'date' => '2026-10-12', 'time' => '10:00',
            'client_name' => 'Ana Souza', 'service_name' => 'Corte', 'price_in_cents' => 5000,
        ]));

        // Act
        $wrong = $this->deleteJson('/api/client/me', ['password' => 'errada123']);
        $deleted = $this->deleteJson('/api/client/me', ['password' => 'segredo123']);

        // Assert
        $wrong->assertUnprocessable();
        $deleted->assertNoContent();
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
        $anonymized = BookingRequest::withoutTenantScope()->findOrFail($booking->id);
        $this->assertSame(['Cliente removido', '', '', null], [$anonymized->client_name, $anonymized->client_whatsapp, $anonymized->client_email, $anonymized->client_id]);
        $this->assertSame('Cliente removido', RevenueEntry::withoutTenantScope()->where('booking_request_id', $booking->id)->value('client_name'));
        $this->assertSame(5000, RevenueEntry::withoutTenantScope()->where('booking_request_id', $booking->id)->value('price_in_cents'));
        $this->postJson('/api/client/login', ['email' => $client->email, 'password' => 'segredo123'])->assertUnauthorized();
    }

    public function test_the_client_downloads_the_account_and_every_appointment(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $client = $this->signedInClient();
        $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Confirmed, attributes: ['client_id' => $client->id]);

        // Act
        $response = $this->get('/api/client/me/export', ['Accept' => 'application/json']);

        // Assert
        $response->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="linkcut-meus-dados.json"')
            ->assertJsonPath('account.email', $client->email)
            ->assertJsonPath('appointments.0.barbershop.slug', 'rafael')
            ->assertJsonStructure(['exported_at']);
    }

    public function test_deleting_also_anonymizes_old_bookings_made_with_the_same_e_mail_before_the_account(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $client = $this->signedInClient();
        $old = $this->bookingRequest($owner, '2026-09-01', '10:00', BookingStatus::Completed, attributes: ['client_email' => $client->email, 'client_id' => null]);
        $stranger = $this->bookingRequest($owner, '2026-09-02', '10:00', BookingStatus::Completed, attributes: ['client_email' => 'outra@example.com', 'client_id' => null]);

        // Act
        $this->deleteJson('/api/client/me', ['password' => 'segredo123'])->assertNoContent();

        // Assert
        $this->assertSame('Cliente removido', BookingRequest::withoutTenantScope()->findOrFail($old->id)->client_name);
        $this->assertSame('', BookingRequest::withoutTenantScope()->findOrFail($old->id)->client_email);
        $this->assertSame('Ana Souza', BookingRequest::withoutTenantScope()->findOrFail($stranger->id)->client_name);
    }

    public function test_account_deletion_anonymizes_tabs_and_revenue_names(): void
    {
        // Arrange: the client was served at two barbershops; another client at the first one.
        $this->freezeMondayMorning('18:00');
        [$owner, $otherOwner] = [$this->barbershop(), $this->barbershop('navalha')];
        $client = $this->signedInClient();
        $own = ['client_id' => $client->id, 'client_email' => $client->email];
        $clientBookingIds = [
            $this->completedBookingId($owner, '10:00', $own),
            $this->completedBookingId($otherOwner, '10:00', $own),
        ];
        $strangerBookingId = $this->completedBookingId($owner, '15:00', ['client_name' => 'Bia Lima', 'client_email' => 'bia@example.com']);
        $amountsBefore = $this->tabAndRevenueAmounts();
        $namesBefore = $this->tabAndRevenueNames($clientBookingIds);
        $this->app['auth']->forgetGuards();
        Passport::actingAs($client, [], 'client');

        // Act
        $this->deleteJson('/api/client/me', ['password' => 'segredo123'])->assertNoContent();

        // Assert
        $this->assertSame(array_fill(0, 4, 'Ana Souza'), $namesBefore);
        $this->assertSame(array_fill(0, 4, 'Cliente removido'), $this->tabAndRevenueNames($clientBookingIds));
        $this->assertSame(['Bia Lima', 'Bia Lima'], $this->tabAndRevenueNames([$strangerBookingId]));
        $this->assertSame(0, Tab::withoutTenantScope()->where('client_name', 'Ana Souza')->count());
        $this->assertSame(0, RevenueEntry::withoutTenantScope()->where('client_name', 'Ana Souza')->count());
        $this->assertSame($amountsBefore, $this->tabAndRevenueAmounts());
    }

    /** @param array<string, mixed> $attributes */
    private function completedBookingId(User $owner, string $startsAt, array $attributes): int
    {
        $booking = $this->bookingRequest($owner, '2026-10-19', $startsAt, BookingStatus::Confirmed, attributes: $attributes);
        $this->actingAsOwner($owner);
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        return $booking->id;
    }

    /**
     * @param  list<int>  $bookingIds
     * @return list<string> tab names, then revenue names
     */
    private function tabAndRevenueNames(array $bookingIds): array
    {
        return [
            ...Tab::withoutTenantScope()->whereIn('booking_request_id', $bookingIds)->pluck('client_name')->all(),
            ...RevenueEntry::withoutTenantScope()->whereIn('booking_request_id', $bookingIds)->pluck('client_name')->all(),
        ];
    }

    /** @return array{tabs: list<array<string, mixed>>, revenue: list<array<string, mixed>>} */
    private function tabAndRevenueAmounts(): array
    {
        return [
            'tabs' => Tab::withoutTenantScope()->orderBy('id')->get(['id', 'subtotal_in_cents', 'discount_in_cents', 'tip_in_cents', 'total_in_cents'])->toArray(),
            'revenue' => RevenueEntry::withoutTenantScope()->orderBy('id')->get(['id', 'price_in_cents', 'cost_in_cents'])->toArray(),
        ];
    }

    private function signedInClient(): Client
    {
        $client = Client::factory()->registered()->create(['name' => 'Ana Souza', 'phone' => '11912345678']);
        Passport::actingAs($client, [], 'client');

        return $client;
    }
}

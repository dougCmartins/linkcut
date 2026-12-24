<?php

declare(strict_types=1);

namespace Domain\Orchestrator\CreateAppointment\Tests\Feature;

use Domain\Client\Models\Client;
use Domain\Identity\Models\User;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

final class SearchBookingClientsTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning('10:00');
    }

    /** @param array<string, mixed> $extra */
    private function book(User $owner, string $name, string $whatsapp, array $extra = []): void
    {
        $this->bookingRequest($owner, '2026-10-21', '10:00', attributes: [
            'client_name' => $name,
            'client_whatsapp' => $whatsapp,
            ...$extra,
        ]);
    }

    public function test_finds_previous_clients_by_name_or_phone(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->book($owner, 'Ana Souza', '11911110000', ['client_email' => 'ana@example.com']);
        $this->book($owner, 'Ana Souza Antiga', '11911110000');
        $this->book($owner, 'Bruno Lima', '11922220000');
        $this->actingAsOwner($owner);

        // Act
        $byName = $this->getJson('/api/schedule/clients?q=ana');
        $byPhone = $this->getJson('/api/schedule/clients?q='.urlencode('(11) 92222'));
        $tooShort = $this->getJson('/api/schedule/clients?q=a');
        $missing = $this->getJson('/api/schedule/clients');

        // Assert
        $byName->assertOk()->assertJsonCount(1)->assertJsonPath('0.whatsapp', '11911110000');
        $byPhone->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'Bruno Lima');
        $tooShort->assertStatus(422);
        $missing->assertStatus(422);
    }

    public function test_returns_at_most_ten_distinct_clients(): void
    {
        // Arrange
        $owner = $this->barbershop();
        for ($i = 0; $i < 12; $i++) {
            $this->book($owner, "Cliente {$i}", '1190000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT));
        }
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/schedule/clients?q=Cliente');

        // Assert
        $response->assertOk()->assertJsonCount(10);
    }

    public function test_search_follows_the_agenda_scope(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $barberStaff] = $this->barberStaff($owner);
        [$seeUnit] = $this->barberStaff($owner, seeUnitAgenda: true);
        $this->book($owner, 'Cliente Dona', '11911110000');
        $this->book($owner, 'Cliente Barbeiro', '11922220000', ['staff_id' => $barberStaff]);

        // Act
        Passport::actingAs($barber);
        $own = $this->getJson('/api/schedule/clients?q=Cliente')->assertOk();
        $this->app['auth']->forgetGuards();
        Passport::actingAs($seeUnit);
        $unit = $this->getJson('/api/schedule/clients?q=Cliente')->assertOk();
        $this->actingAsOwner($owner);
        $whole = $this->getJson('/api/schedule/clients?q=Cliente')->assertOk();

        // Assert
        $this->assertSame(['Cliente Barbeiro'], array_column($own->json(), 'name'));
        $this->assertCount(2, $unit->json());
        $this->assertCount(2, $whole->json());
    }

    public function test_never_returns_other_tenants_or_unbooked_global_clients(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('outra');
        $this->book($other, 'Cliente Outra', '11933330000');
        Client::factory()->create(['name' => 'Cliente Global']);
        $this->book($owner, 'Cliente Daqui', '11911110000');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/schedule/clients?q=Cliente');

        // Assert
        $response->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'Cliente Daqui');
    }

    public function test_wildcards_are_escaped(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->book($owner, 'Ana Souza', '11911111111');
        $this->book($owner, '100%_Fiel', '11922222222');
        $this->actingAsOwner($owner);

        // Act
        $percent = $this->getJson('/api/schedule/clients?q=%25%25')->assertOk();
        $afterZero = $this->getJson('/api/schedule/clients?q=0%25')->assertOk();
        $both = $this->getJson('/api/schedule/clients?q='.urlencode('0%_F'))->assertOk();
        $underscore = $this->getJson('/api/schedule/clients?q=A_')->assertOk();

        // Assert
        $this->assertSame([], $percent->json());
        $this->assertSame(['100%_Fiel'], array_column($afterZero->json(), 'name'));
        $this->assertSame(['100%_Fiel'], array_column($both->json(), 'name'));
        $this->assertSame([], $underscore->json());
    }

    public function test_single_digit_does_not_match_unrelated_phones(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->book($owner, 'Bruno Lima', '11922220000');
        $this->actingAsOwner($owner);

        // Act
        $oneDigit = $this->getJson('/api/schedule/clients?q='.urlencode('Ana 2'))->assertOk();
        $twoDigits = $this->getJson('/api/schedule/clients?q=22')->assertOk();

        // Assert
        $this->assertSame([], $oneDigit->json());
        $this->assertSame(['Bruno Lima'], array_column($twoDigits->json(), 'name'));
    }

    public function test_suggestion_has_no_money_or_notes(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->book($owner, 'Ana Souza', '11911110000', ['client_email' => 'ana@example.com', 'client_notes' => 'segredo', 'price_in_cents' => 5000, 'client_id' => Client::factory()->create()->id]);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/schedule/clients?q=Ana');

        // Assert
        $response->assertOk()->assertExactJson([['name' => 'Ana Souza', 'whatsapp' => '11911110000', 'email' => 'ana@example.com']]);
    }

    public function test_requires_authentication(): void
    {
        // Arrange
        $this->barbershop();

        // Act
        $response = $this->getJson('/api/schedule/clients?q=Ana');

        // Assert
        $response->assertUnauthorized();
    }

    public function test_email_comes_from_the_latest_booking_that_has_one(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->book($owner, 'Ana Antiga', '11911110000', ['client_email' => 'ana@example.com']);
        $this->book($owner, 'Ana Souza', '11911110000');
        $this->book($owner, 'Bruno Antigo', '11922220000', ['client_email' => 'bruno.antigo@example.com']);
        $this->book($owner, 'Bruno Lima', '11922220000', ['client_email' => 'bruno@example.com']);
        $this->book($owner, 'Bruno Lima', '11922220000');
        $this->actingAsOwner($owner);

        // Act
        $ana = $this->getJson('/api/schedule/clients?q=Ana');
        $bruno = $this->getJson('/api/schedule/clients?q=Bruno');

        // Assert
        $ana->assertOk()->assertExactJson([['name' => 'Ana Souza', 'whatsapp' => '11911110000', 'email' => 'ana@example.com']]);
        $bruno->assertOk()->assertExactJson([['name' => 'Bruno Lima', 'whatsapp' => '11922220000', 'email' => 'bruno@example.com']]);
    }

    public function test_email_is_empty_when_no_booking_has_one(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $this->book($owner, 'Ana Souza', '11911110000');
        $this->book($owner, 'Ana Souza', '11911110000');
        $this->actingAsOwner($owner);

        // Act
        $response = $this->getJson('/api/schedule/clients?q=Ana');

        // Assert
        $response->assertOk()->assertExactJson([['name' => 'Ana Souza', 'whatsapp' => '11911110000', 'email' => '']]);
    }

    public function test_email_never_comes_from_another_tenant_or_from_a_colleague(): void
    {
        // Arrange
        $owner = $this->barbershop();
        $other = $this->barbershop('outra');
        [$barber, $barberStaff] = $this->barberStaff($owner);
        $this->book($other, 'Ana Souza', '11911110000', ['client_email' => 'outra@example.com']);
        $this->book($owner, 'Ana Souza', '11911110000');
        $this->book($owner, 'Bruno Lima', '11922220000', ['client_email' => 'colega@example.com']);
        $this->book($owner, 'Bruno Lima', '11922220000', ['staff_id' => $barberStaff]);

        // Act
        $this->actingAsOwner($owner);
        $ownerSearch = $this->getJson('/api/schedule/clients?q=Ana')->assertOk();
        $this->app['auth']->forgetGuards();
        Passport::actingAs($barber);
        $barberSearch = $this->getJson('/api/schedule/clients?q=Bruno')->assertOk();

        // Assert
        $ownerSearch->assertExactJson([['name' => 'Ana Souza', 'whatsapp' => '11911110000', 'email' => '']]);
        $barberSearch->assertExactJson([['name' => 'Bruno Lima', 'whatsapp' => '11922220000', 'email' => '']]);
    }
}

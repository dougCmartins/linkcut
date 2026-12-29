<?php

declare(strict_types=1);

namespace Domain\Orchestrator\BarbershopAccount\Tests\Feature;

use Domain\Cashier\Enums\CashMovementKind;
use Domain\Cashier\Enums\CashSessionStatus;
use Domain\Cashier\Models\CashMovement;
use Domain\Cashier\Models\CashSession;
use Domain\Client\Models\Client;
use Domain\Finance\Models\CommissionEntry;
use Domain\Finance\Models\CommissionRule;
use Domain\Finance\Models\RevenueEntry;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Identity\Tests\Concerns\SignsIn;
use Domain\Orchestrator\Cashier\Tests\Concerns\CashierFixtures;
use Domain\Sales\Enums\PaymentMethod;
use Domain\Sales\Enums\TabItemKind;
use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Models\Tab;
use Domain\Sales\Models\TabItem;
use Domain\Sales\Models\TabPayment;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Models\BookingRequest;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Image;
use Domain\Settings\Models\ProfileSettings;
use Domain\Settings\Models\Service;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffInvite;
use Domain\Team\Models\StaffPermission;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** LGPD for barbers: download every data of the barbershop, or delete the account and everything in it. */
final class BarbershopAccountTest extends TestCase
{
    use CashierFixtures;
    use RefreshDatabase;
    use ScheduleFixtures;
    use SignsIn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparePassport();
        Storage::fake(Image::DISK);
    }

    /** A barbershop with a photo (file on disk), a booking and a revenue entry. */
    private function barbershopWithData(string $slug = 'rafael'): User
    {
        $owner = $this->barbershop($slug);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($owner): void {
            Storage::disk(Image::DISK)->put("tenants/{$owner->tenant_id}/images/foto.webp", 'img');
            $image = Image::query()->create(['path' => "tenants/{$owner->tenant_id}/images/foto.webp", 'mime' => 'image/webp', 'size' => 3, 'width' => 1, 'height' => 1]);
            ProfileSettings::query()->firstOrFail()->update(['avatar_image_id' => $image->id]);
            RevenueEntry::query()->create(['date' => '2026-10-12', 'time' => '10:00', 'client_name' => 'Ana', 'service_name' => 'Corte', 'price_in_cents' => 5000]);
        });
        $this->bookingRequest($owner, '2026-10-21', '10:00', BookingStatus::Confirmed);

        return $owner;
    }

    public function test_the_barber_downloads_every_data_of_the_barbershop(): void
    {
        // Arrange
        $owner = $this->barbershopWithData();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->get('/api/account/export', ['Accept' => 'application/json']);

        // Assert
        $response->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="linkcut-meus-dados.json"');
        $response->assertJsonPath('barbershop.slug', 'rafael')
            ->assertJsonPath('account.email', $owner->email)
            ->assertJsonPath('bookings.0.service_name', 'Corte')
            ->assertJsonPath('finance.revenue_entries.0.price_in_cents', 5000)
            ->assertJsonStructure(['exported_at', 'team', 'settings' => ['profile', 'schedule', 'theme']]);
    }

    public function test_export_includes_staff_phone_and_birthday(): void
    {
        // Arrange
        $owner = $this->barbershopWithData();
        $staffId = $this->ownerStaffId($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staffId}", ['phone' => '+5511988887777', 'birthday' => '1990-05-17'])->assertOk();

        // Act
        $response = $this->get('/api/account/export', ['Accept' => 'application/json']);

        // Assert
        $member = collect($response->assertOk()->json('team'))->firstWhere('id', $staffId);
        $this->assertSame('+5511988887777', $member['phone']);
        $this->assertSame('1990-05-17', $member['birthday']);
    }

    public function test_deleting_needs_the_password_and_the_link_typed_again(): void
    {
        // Arrange
        $owner = $this->barbershopWithData();
        $this->actingAsOwner($owner);

        // Act
        $wrongPassword = $this->deleteJson('/api/account', ['password' => 'errada123', 'slug_confirmation' => 'rafael']);
        $wrongSlug = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => 'outra']);

        // Assert
        $wrongPassword->assertUnprocessable()->assertJsonValidationErrors('password');
        $wrongSlug->assertUnprocessable()->assertJsonValidationErrors('slug_confirmation');
        $this->assertSame(1, Tenant::query()->count());
    }

    public function test_deleting_removes_everything_of_the_barbershop_and_nothing_of_the_others(): void
    {
        // Arrange
        $owner = $this->barbershopWithData();
        $other = $this->barbershopWithData('navalha');
        $client = Client::factory()->registered()->create();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => ' Rafael ']);

        // Assert
        $response->assertNoContent();
        $this->assertNull(Tenant::query()->find($owner->tenant_id));
        $this->assertNull(User::query()->find($owner->id));
        foreach ([BookingRequest::class, RevenueEntry::class, Service::class, ProfileSettings::class, Image::class] as $model) {
            $this->assertSame(0, $model::withoutTenantScope()->where('tenant_id', $owner->tenant_id)->count(), $model);
            $this->assertGreaterThan(0, $model::withoutTenantScope()->where('tenant_id', $other->tenant_id)->count(), $model);
        }
        Storage::disk(Image::DISK)->assertMissing("tenants/{$owner->tenant_id}/images/foto.webp");
        Storage::disk(Image::DISK)->assertExists("tenants/{$other->tenant_id}/images/foto.webp");
        $this->assertNotNull($client->fresh());
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/login', ['email' => $owner->email, 'password' => 'password', 'slug' => 'rafael'])->assertUnauthorized();
    }

    /** A barber of the owner's unit, with a login. */
    private function barberOf(User $owner): User
    {
        $barber = User::factory()->create([
            'tenant_id' => $owner->tenant_id,
            'organization_id' => $owner->organization_id,
            'role' => UserRole::Barber,
            'email' => 'barbeiro@example.com',
        ]);
        app(CurrentTenant::class)->run($owner->tenant_id, function () use ($barber): void {
            $staff = Staff::query()->create(['user_id' => $barber->id, 'name' => 'Barbeiro', 'active' => true]);
            StaffPermission::query()->create(['staff_id' => $staff->id, 'see_prices' => true]);
        });

        return $barber;
    }

    public function test_a_barber_can_neither_download_nor_delete_the_barbershop(): void
    {
        // Arrange
        $owner = $this->barbershopWithData();
        $barber = $this->barberOf($owner);
        Passport::actingAs($barber);

        // Act
        $export = $this->getJson('/api/account/export');
        $delete = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => 'rafael']);

        // Assert
        $export->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $delete->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertNotNull(Tenant::query()->find($owner->tenant_id));
        $this->assertNotNull(User::query()->find($owner->id));
    }

    public function test_the_export_carries_invites_commissions_and_the_brand_without_tokens(): void
    {
        // Arrange
        $owner = $this->barbershopWithData();
        $this->actingAsOwner($owner);
        $serviceId = $this->serviceId($owner, 'Corte');
        $this->postJson('/api/team/staff', ['name' => 'Ana', 'email' => 'ana@example.com'])->assertCreated();
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $serviceId, 'staff_id' => null, 'percent' => 500, 'starts_on' => '2026-01-01',
        ])->assertSuccessful();
        $this->freezeMondayMorning('18:00');
        $booking = $this->bookingRequest($owner, '2026-10-19', '14:00', BookingStatus::Confirmed);
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        // Act
        $response = $this->get('/api/account/export', ['Accept' => 'application/json']);

        // Assert
        $response->assertOk()
            ->assertJsonPath('team_invites.0.email', 'ana@example.com')
            ->assertJsonPath('commission.rules.0.percent', 500)
            ->assertJsonCount(1, 'commission.entries')
            ->assertJsonPath('organization.organization.id', $owner->organization_id)
            ->assertJsonPath('organization.units.0.slug', 'rafael')
            ->assertJsonStructure(['commission' => ['rules', 'adjustments', 'entries', 'closings']]);
        $this->assertStringNotContainsString('token', $response->getContent());
    }

    public function test_deleting_takes_the_team_commissions_and_the_brand(): void
    {
        // Arrange
        $owner = $this->barbershopWithData();
        $this->barberOf($owner);
        $this->actingAsOwner($owner);
        $serviceId = $this->serviceId($owner, 'Corte');
        $this->postJson('/api/team/staff', ['name' => 'Ana', 'email' => 'ana@example.com'])->assertCreated();
        $this->postJson('/api/finance/commission/rules', [
            'service_id' => $serviceId, 'staff_id' => null, 'percent' => 500, 'starts_on' => '2026-01-01',
        ])->assertSuccessful();
        $this->freezeMondayMorning('18:00');
        $booking = $this->bookingRequest($owner, '2026-10-19', '14:00', BookingStatus::Confirmed);
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();

        // Act
        $response = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => 'rafael']);

        // Assert
        $response->assertNoContent();
        $this->assertSame(0, Staff::withoutTenantScope()->where('tenant_id', $owner->tenant_id)->count());
        $this->assertSame(0, StaffInvite::query()->count());
        $this->assertSame(0, CommissionEntry::withoutTenantScope()->where('tenant_id', $owner->tenant_id)->count());
        $this->assertSame(0, CommissionRule::withoutTenantScope()->where('tenant_id', $owner->tenant_id)->count());
        $this->assertNull(Organization::query()->find($owner->organization_id));
        $this->assertNull(User::query()->where('email', 'barbeiro@example.com')->first());
    }

    public function test_deleting_the_barbershop_removes_its_tabs(): void
    {
        // Arrange
        $this->freezeMondayMorning('18:00');
        [$other, $owner] = [$this->barbershop('navalha'), $this->barbershop()];
        foreach ([$other, $owner] as $barber) {
            $this->closedAndPaidTab($barber);
        }

        // Act
        $response = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => 'rafael']);

        // Assert
        $response->assertNoContent();
        foreach ([Tab::class, TabItem::class, TabPayment::class] as $model) {
            $this->assertSame(0, $model::withoutTenantScope()->where('tenant_id', $owner->tenant_id)->count(), $model);
            $this->assertSame(1, $model::withoutTenantScope()->where('tenant_id', $other->tenant_id)->count(), $model);
        }
    }

    /** A concluded appointment with its tab, one item and one payment; the owner stays signed in. */
    private function closedAndPaidTab(User $owner): void
    {
        $booking = $this->bookingRequest($owner, '2026-10-19', '15:00', BookingStatus::Confirmed);
        $this->actingAsOwner($owner);
        $this->postJson("/api/schedule/requests/{$booking->id}/complete")->assertSuccessful();
        app(CurrentTenant::class)->run($owner->tenant_id, fn () => TabPayment::query()->create([
            'tab_id' => Tab::query()->sole()->id, 'method' => PaymentMethod::Cash, 'amount_in_cents' => 5000,
        ]));
    }

    public function test_export_includes_the_cashier_of_this_barbershop_only(): void
    {
        // Arrange — the rows of the two barbershops alternate, with amounts and texts that appear nowhere else
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $closed = $this->cashierWithMovements($owner, 'mine', 7_310_001, CashSessionStatus::Closed);
        $theirs = $this->cashierWithMovements($other, 'theirs', 9_420_001);
        $open = $this->cashierWithMovements($owner, 'mine', 7_310_101);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->get('/api/account/export', ['Accept' => 'application/json']);

        // Assert
        $response->assertOk()
            ->assertJsonPath('cashier.0.status', 'closed')
            ->assertJsonPath('cashier.0.opening_in_cents', 7_310_001)
            ->assertJsonPath('cashier.0.note', 'mine')
            ->assertJsonPath('cashier.0.movements.0.kind', 'supply')
            ->assertJsonPath('cashier.0.movements.0.amount_in_cents', 7_310_002)
            ->assertJsonPath('cashier.0.movements.1.kind', 'advance')
            ->assertJsonPath('cashier.0.movements.1.description', 'mine')
            ->assertJsonPath('cashier.1.status', 'open');
        $exported = array_map(static fn (array $session): array => [
            'session' => $session['id'],
            'movements' => array_column($session['movements'], 'id'),
        ], $response->json('cashier'));
        $this->assertSame([$closed, $open], $exported);
        $this->assertNotContains($theirs['session'], array_column($exported, 'session'));
        $this->assertEmpty(array_intersect($theirs['movements'], array_merge(...array_column($exported, 'movements'))));
        $this->assertStringNotContainsString('theirs', $response->getContent());
        $this->assertStringNotContainsString('94200', $response->getContent());
    }

    public function test_export_includes_the_tabs_of_this_barbershop_only(): void
    {
        // Arrange — the rows of the two barbershops alternate: a closed tab of each, then an open and empty one of mine
        $this->freezeMondayMorning('18:00');
        [$owner, $other] = [$this->barbershop(), $this->barbershop('navalha')];
        $this->closedAndPaidTab($other);
        $this->closedAndPaidTab($owner);
        $this->postJson('/api/sales/tabs', ['client_name' => 'Bia'])->assertSuccessful();
        $this->actingAsOwner($other);
        $this->postJson('/api/sales/tabs', ['client_name' => 'theirs'])->assertSuccessful();
        $mine = app(CurrentTenant::class)->run($owner->tenant_id, fn (): array => Tab::query()->orderBy('id')->pluck('id')->all());
        $this->actingAsOwner($owner);

        // Act
        $response = $this->get('/api/account/export', ['Accept' => 'application/json']);

        // Assert
        $response->assertOk()
            ->assertJsonPath('sales.*.id', $mine)
            ->assertJsonPath('sales.*.status', ['closed', 'open'])
            ->assertJsonPath('sales.0.total_in_cents', 5000)
            ->assertJsonCount(1, 'sales.0.items')
            ->assertJsonPath('sales.0.items.0.name', 'Corte')
            ->assertJsonPath('sales.0.items.0.tab_id', $mine[0])
            ->assertJsonCount(1, 'sales.0.payments')
            ->assertJsonPath('sales.0.payments.0.method', 'cash')
            ->assertJsonPath('sales.0.payments.0.amount_in_cents', 5000)
            ->assertJsonPath('sales.0.payments.0.tab_id', $mine[0])
            ->assertJsonPath('sales.1.client_name', 'Bia')
            ->assertJsonPath('sales.1.items', []);
        $this->assertStringNotContainsString('theirs', $response->getContent());
    }

    public function test_export_reads_the_tabs_in_batch(): void
    {
        // Arrange
        [$one, $five] = [$this->barbershop(), $this->barbershop('navalha')];
        foreach ([[$one, 1], [$five, 5]] as [$owner, $count]) {
            app(CurrentTenant::class)->run($owner->tenant_id, function () use ($count): void {
                for ($index = 0; $index < $count; $index++) {
                    $tab = Tab::query()->create(['date' => '2026-10-19', 'status' => TabStatus::Open]);
                    TabItem::query()->create(['tab_id' => $tab->id, 'kind' => TabItemKind::Product, 'name' => 'Pomada', 'list_price_in_cents' => 3500, 'charged_in_cents' => 3500]);
                    TabPayment::query()->create(['tab_id' => $tab->id, 'method' => PaymentMethod::Pix, 'amount_in_cents' => 3500]);
                }
            });
        }
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        // Act
        $counts = [];
        foreach ([[$one, 1], [$five, 5]] as [$owner, $count]) {
            $this->actingAsOwner($owner);
            $queries = 0;
            $this->getJson('/api/account/export')->assertOk()->assertJsonCount($count, 'sales')->assertJsonCount(1, 'sales.0.payments');
            $counts[] = $queries;
        }

        // Assert
        $this->assertSame($counts[0], $counts[1], "1 tab: {$counts[0]} queries; 5 tabs: {$counts[1]}");
    }

    public function test_deleting_the_barbershop_removes_its_cashier(): void
    {
        // Arrange
        [$other, $owner] = [$this->barbershop('navalha'), $this->barbershop()];
        foreach ([$other, $owner] as $barber) {
            $this->cashierWithMovements($barber, 'cashier', 1_000);
        }
        $this->actingAsOwner($owner);

        // Act
        $response = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => 'rafael']);

        // Assert
        $response->assertNoContent();
        foreach ([CashSession::class => 1, CashMovement::class => 2] as $model => $kept) {
            $this->assertSame(0, $model::withoutTenantScope()->where('tenant_id', $owner->tenant_id)->count(), $model);
            $this->assertSame($kept, $model::withoutTenantScope()->where('tenant_id', $other->tenant_id)->count(), $model);
        }
    }

    /**
     * A cash session with a supply and an advance; the amounts are `$amountInCents` and the next two.
     *
     * @return array{session: int, movements: list<int>}
     */
    private function cashierWithMovements(User $owner, string $text, int $amountInCents, CashSessionStatus $status = CashSessionStatus::Open): array
    {
        $staffId = $this->ownerStaffId($owner);

        return app(CurrentTenant::class)->run($owner->tenant_id, function () use ($text, $amountInCents, $status, $staffId): array {
            $session = $this->cashSession('2026-10-19', [
                'status' => $status,
                'open_guard' => $status === CashSessionStatus::Open ? 1 : null,
                'opening_in_cents' => $amountInCents,
                'note' => $text,
            ]);
            $movements = [];
            foreach ([CashMovementKind::Supply, CashMovementKind::Advance] as $index => $kind) {
                $movements[] = (int) CashMovement::query()->create([
                    'cash_session_id' => $session->id,
                    'kind' => $kind,
                    'amount_in_cents' => $amountInCents + 1 + $index,
                    'description' => $text,
                    'staff_id' => $kind === CashMovementKind::Advance ? $staffId : null,
                    'occurred_on' => '2026-10-19',
                    'created_by' => 1,
                ])->id;
            }

            return ['session' => (int) $session->id, 'movements' => $movements];
        });
    }

    public function test_a_unit_of_a_brand_with_other_units_is_not_deleted(): void
    {
        // Arrange
        $owner = $this->barbershopWithData();
        $this->actingAsOwner($owner);
        $this->postJson('/api/organization/units', [
            'name' => 'Filial Centro',
            'slug' => 'filial-centro',
            'copy_settings' => false,
            'address' => [
                'zip_code' => '01304001', 'street' => 'Rua Augusta', 'number' => '100', 'complement' => null,
                'district' => 'Consolação', 'city' => 'São Paulo', 'state' => 'SP',
                'latitude' => -23.5578, 'longitude' => -46.6604,
            ],
        ])->assertCreated();

        // Act
        $response = $this->deleteJson('/api/account', ['password' => 'password', 'slug_confirmation' => 'rafael']);

        // Assert
        $response->assertStatus(409)->assertJsonPath('code', 'ORGANIZATION_HAS_OTHER_UNITS');
        $this->assertSame(2, Tenant::query()->where('organization_id', $owner->organization_id)->count());
        $this->assertNotNull(User::query()->find($owner->id));
    }
}

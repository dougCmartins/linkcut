<?php

declare(strict_types=1);

namespace Domain\Team\Tests\Feature;

use Domain\Identity\Tests\Concerns\SignsIn;
use Domain\Orchestrator\StaffMove\Tests\Concerns\StaffMoveFixtures;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** The staff profile (docs/decisoes/0010): optional phone and birthday, edited by the owner only. */
final class UpdateStaffProfileTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;
    use SignsIn;
    use StaffMoveFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparePassport();
        Notification::fake();
    }

    public function test_owner_saves_phone_and_birthday(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);

        // Act
        $response = $this->patchJson("/api/team/staff/{$staff->id}", ['phone' => '+5511988887777', 'birthday' => '1990-05-17']);

        // Assert
        $response->assertOk()->assertJsonPath('phone', '+5511988887777')->assertJsonPath('birthday', '1990-05-17');
        $listed = collect($this->getJson('/api/team/staff')->assertOk()->json())->firstWhere('id', $staff->id);
        $this->assertSame('+5511988887777', $listed['phone']);
        $this->assertSame('1990-05-17', $listed['birthday']);
    }

    public function test_invalid_phone_and_birthday_are_rejected(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $url = "/api/team/staff/{$staff->id}";

        // Act
        $shortPhone = $this->patchJson($url, ['phone' => '12345']);
        $letters = $this->patchJson($url, ['phone' => '+55 11 98888-7777']);
        $future = $this->patchJson($url, ['birthday' => now()->addDay()->toDateString()]);
        $tooOld = $this->patchJson($url, ['birthday' => '1899-12-31']);
        $badFormat = $this->patchJson($url, ['birthday' => '17/05/1990']);

        // Assert
        $shortPhone->assertUnprocessable()->assertJsonValidationErrors('phone');
        $letters->assertUnprocessable()->assertJsonValidationErrors('phone');
        $future->assertUnprocessable()->assertJsonValidationErrors('birthday');
        $tooOld->assertUnprocessable()->assertJsonValidationErrors('birthday');
        $badFormat->assertUnprocessable()->assertJsonValidationErrors('birthday');
        $this->assertNull(app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->whereKey($staff->id)->value('phone')));
    }

    public function test_phone_and_birthday_are_optional(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $url = "/api/team/staff/{$staff->id}";
        $this->patchJson($url, ['phone' => '+5511988887777', 'birthday' => '1990-05-17'])->assertOk();

        // Act
        $untouched = $this->patchJson($url, []);
        $cleared = $this->patchJson($url, ['phone' => null, 'birthday' => null]);

        // Assert
        $untouched->assertOk()->assertJsonPath('phone', '+5511988887777')->assertJsonPath('birthday', '1990-05-17');
        $cleared->assertOk()->assertJsonPath('phone', null)->assertJsonPath('birthday', null);
    }

    public function test_barber_cannot_edit_a_profile(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [$barber, $staff] = $this->teamBarber($owner);
        [, $colleague] = $this->barberStaff($owner);
        $this->actingAsOwner($barber);

        // Act
        $own = $this->patchJson("/api/team/staff/{$staff->id}", ['phone' => '+5511988887777']);
        $other = $this->patchJson("/api/team/staff/{$colleague}", ['phone' => '+5511977776666']);

        // Assert
        $own->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $other->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertNull(app(CurrentTenant::class)->run($owner->tenant_id, fn () => Staff::query()->whereKey($staff->id)->value('phone')));
    }

    public function test_barber_list_has_only_own_profile_data(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [$barber, $staff] = $this->teamBarber($owner);
        [, $colleague] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staff->id}", ['phone' => '+5511988887777', 'birthday' => '1990-05-17'])->assertOk();
        $this->patchJson("/api/team/staff/{$colleague}", ['phone' => '+5511977776666', 'birthday' => '1985-01-02'])->assertOk();
        $this->actingAsOwner($barber);

        // Act
        $response = $this->getJson('/api/team/staff');

        // Assert
        $response->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $staff->id)
            ->assertJsonPath('0.phone', '+5511988887777')->assertJsonPath('0.birthday', '1990-05-17');
        $this->assertStringNotContainsString('5511977776666', $response->getContent());
        $this->assertStringNotContainsString('1985-01-02', $response->getContent());
    }

    public function test_profile_of_another_tenant_is_not_found(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        $branch = $this->branchOf($owner);
        $inBranch = app(CurrentTenant::class)->run($branch, fn (): int => Staff::query()->create(['user_id' => null, 'name' => 'Filial', 'active' => true])->id);
        $stranger = $this->barbershop('other');
        $inOther = app(CurrentTenant::class)->run($stranger->tenant_id, fn (): int => Staff::query()->create(['user_id' => null, 'name' => 'Outro', 'active' => true])->id);
        $this->actingAsOwner($owner);

        // Act
        $otherUnit = $this->patchJson("/api/team/staff/{$inBranch}", ['phone' => '+5511988887777']);
        $otherShop = $this->patchJson("/api/team/staff/{$inOther}", ['phone' => '+5511988887777']);

        // Assert
        $otherUnit->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $otherShop->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
        $this->assertNull(app(CurrentTenant::class)->run($branch, fn () => Staff::query()->whereKey($inBranch)->value('phone')));
        $this->assertNull(app(CurrentTenant::class)->run($stranger->tenant_id, fn () => Staff::query()->whereKey($inOther)->value('phone')));
    }

    public function test_public_staff_does_not_expose_phone_or_birthday(): void
    {
        // Arrange
        $owner = $this->barbershop('rafael');
        [, $staff] = $this->teamBarber($owner);
        $this->actingAsOwner($owner);
        $this->patchJson("/api/team/staff/{$staff->id}", ['phone' => '+5511988887777', 'birthday' => '1990-05-17'])->assertOk();

        // Act
        $response = $this->getJson('/api/public/rafael/staff');

        // Assert
        $response->assertOk()->assertJsonFragment(['id' => $staff->id]);
        $this->assertStringNotContainsString('phone', $response->getContent());
        $this->assertStringNotContainsString('birthday', $response->getContent());
        $this->assertStringNotContainsString('5511988887777', $response->getContent());
    }
}

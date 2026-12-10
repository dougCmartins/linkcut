<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Tests\Feature;

use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Domain\Settings\Models\Image;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class StaffPhotoTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(Image::DISK);
    }

    public function test_owner_sets_a_barber_photo_and_public_list_shows_its_url(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $image = $this->uploadImage();
        $before = $this->getJson('/api/public/rafael/staff')->assertOk();
        $this->assertNull(collect($before->json())->firstWhere('id', $staffId)['avatar'] ?? null);

        // Act
        $response = $this->putJson("/api/team/staff/{$staffId}/photo", ['image_id' => $image['id']]);
        $public = $this->getJson('/api/public/rafael/staff')->assertOk();

        // Assert
        $response->assertOk();
        $response->assertJsonPath('avatar', $image['url']);
        $this->assertSame($image['url'], collect($public->json())->firstWhere('id', $staffId)['avatar']);
        $this->assertSame($barber->name, collect($public->json())->firstWhere('id', $staffId)['name']);
    }

    public function test_owner_removes_the_photo(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $image = $this->uploadImage();
        $this->putJson("/api/team/staff/{$staffId}/photo", ['image_id' => $image['id']])->assertOk();

        // Act
        $response = $this->putJson("/api/team/staff/{$staffId}/photo", ['image_id' => null]);
        $public = $this->getJson('/api/public/rafael/staff')->assertOk();

        // Assert
        $response->assertOk();
        $response->assertJsonPath('avatar', null);
        $this->assertNull(collect($public->json())->firstWhere('id', $staffId)['avatar']);
    }

    public function test_image_from_another_tenant_is_refused(): void
    {
        // Arrange
        $ownerA = $this->barbershop('loja-a');
        $ownerB = $this->barbershop('loja-b');
        [, $staffId] = $this->barberStaff($ownerA);
        $this->actingAsOwner($ownerB);
        $foreignImageId = $this->uploadImage()['id'];
        $this->actingAsOwner($ownerA);

        // Act
        $response = $this->putJson("/api/team/staff/{$staffId}/photo", ['image_id' => $foreignImageId]);

        // Assert
        $response->assertUnprocessable()->assertJsonPath('code', 'IMAGE_NOT_FOUND');
        $this->assertNull(app(CurrentTenant::class)->run(
            $ownerA->tenant_id,
            fn () => Staff::query()->whereKey($staffId)->value('avatar_image_id'),
        ));
    }

    public function test_barber_from_another_tenant_is_not_found(): void
    {
        // Arrange
        $ownerA = $this->barbershop('loja-a');
        $ownerB = $this->barbershop('loja-b');
        [, $staffIdB] = $this->barberStaff($ownerB);
        $this->actingAsOwner($ownerA);
        $imageId = $this->uploadImage()['id'];

        // Act
        $response = $this->putJson("/api/team/staff/{$staffIdB}/photo", ['image_id' => $imageId]);

        // Assert
        $response->assertNotFound()->assertJsonPath('code', 'STAFF_NOT_FOUND');
    }

    public function test_public_list_never_leaks_other_tenant_photos(): void
    {
        // Arrange
        $ownerA = $this->barbershop('loja-a');
        $ownerB = $this->barbershop('loja-b');
        [, $staffA] = $this->barberStaff($ownerA);
        [, $staffB] = $this->barberStaff($ownerB);
        $this->actingAsOwner($ownerA);
        $imageA = $this->uploadImage();
        $this->putJson("/api/team/staff/{$staffA}/photo", ['image_id' => $imageA['id']])->assertOk();
        $this->actingAsOwner($ownerB);
        $imageB = $this->uploadImage();
        $this->putJson("/api/team/staff/{$staffB}/photo", ['image_id' => $imageB['id']])->assertOk();

        // Act
        $public = $this->getJson('/api/public/loja-a/staff')->assertOk()->json();

        // Assert
        $ids = collect($public)->pluck('id')->all();
        $this->assertContains($staffA, $ids);
        $this->assertNotContains($staffB, $ids);
        $this->assertSame($imageA['url'], collect($public)->firstWhere('id', $staffA)['avatar']);
        $this->assertNotSame($imageB['url'], collect($public)->firstWhere('id', $staffA)['avatar']);
        foreach ($public as $row) {
            $this->assertArrayNotHasKey('avatar_image_id', $row);
        }
    }

    public function test_non_owner_is_rejected(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $imageId = $this->uploadImage()['id'];
        $this->actingAsOwner($barber);

        // Act
        $asBarber = $this->putJson("/api/team/staff/{$staffId}/photo", ['image_id' => $imageId]);
        $this->app['auth']->forgetGuards();
        $asGuest = $this->putJson("/api/team/staff/{$staffId}/photo", ['image_id' => $imageId]);

        // Assert
        $asBarber->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $asGuest->assertUnauthorized();
        $this->assertNull(app(CurrentTenant::class)->run(
            $owner->tenant_id,
            fn () => Staff::query()->whereKey($staffId)->value('avatar_image_id'),
        ));
    }

    public function test_team_list_shows_the_photo_url(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $image = $this->uploadImage();
        $this->putJson("/api/team/staff/{$staffId}/photo", ['image_id' => $image['id']])->assertOk();

        // Act
        $list = $this->getJson('/api/team/staff')->assertOk()->json();

        // Assert
        $this->assertSame($image['url'], collect($list)->firstWhere('id', $staffId)['avatar']);
    }

    public function test_toggling_active_or_permissions_keeps_the_photo_url(): void
    {
        // Arrange
        $owner = $this->barbershop();
        [, $staffId] = $this->barberStaff($owner);
        $this->actingAsOwner($owner);
        $image = $this->uploadImage();
        $this->putJson("/api/team/staff/{$staffId}/photo", ['image_id' => $image['id']])->assertOk();
        $listUrl = collect($this->getJson('/api/team/staff')->assertOk()->json())->firstWhere('id', $staffId)['avatar'];

        // Act
        $active = $this->patchJson("/api/team/staff/{$staffId}/active", ['active' => false]);
        $permissions = $this->patchJson("/api/team/staff/{$staffId}/permissions", [
            'see_prices' => true,
            'see_own_commission' => false,
            'commission_view' => 'none',
            'see_unit_agenda' => false,
        ]);

        // Assert
        $active->assertOk()->assertJsonPath('avatar', $listUrl);
        $permissions->assertOk()->assertJsonPath('avatar', $listUrl);
        $this->assertSame($image['url'], $listUrl);
    }

    /** @return array{id: int, url: string} */
    private function uploadImage(): array
    {
        $image = imagecreatetruecolor(10, 10);
        $path = tempnam(sys_get_temp_dir(), 'png');
        imagepng($image, $path);
        $file = new UploadedFile($path, 'foto.png', 'image/png', null, true);
        $json = $this->post('/api/settings/images', ['file' => $file], ['Accept' => 'application/json'])
            ->assertCreated()
            ->json();

        return ['id' => (int) $json['id'], 'url' => (string) $json['url']];
    }
}

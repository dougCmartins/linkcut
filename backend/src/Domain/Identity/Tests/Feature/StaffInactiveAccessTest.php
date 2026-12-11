<?php

declare(strict_types=1);

namespace Domain\Identity\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\RefreshToken;
use Domain\Identity\Models\User;
use Domain\Identity\Tests\Concerns\SignsIn;
use Domain\Team\Models\Staff;
use Domain\Tenant\Context\CurrentTenant;
use Domain\Tenant\Models\Organization;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** D5 (docs/planos/conta-e-acesso): a removed barber loses the sessions and cannot sign in or refresh until restored. */
final class StaffInactiveAccessTest extends TestCase
{
    use RefreshDatabase;
    use SignsIn;

    private Organization $brand;

    private Tenant $unitA;

    private Tenant $unitB;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparePassport();
        $this->brand = Organization::factory()->create(['slug' => 'marca']);
        $this->unitA = Tenant::factory()->create(['organization_id' => $this->brand->id, 'is_main' => true, 'slug' => 'marca']);
        $this->unitB = Tenant::factory()->create(['organization_id' => $this->brand->id, 'is_main' => false, 'slug' => 'marca-b']);
        $this->owner = User::factory()->create(['tenant_id' => $this->unitA->id, 'organization_id' => $this->brand->id, 'role' => UserRole::Owner]);
        $this->brand->update(['owner_user_id' => $this->owner->id]);
    }

    public function test_removed_barber_cannot_sign_in_and_can_after_restore(): void
    {
        // Arrange
        [$barber, $staff] = $this->barber($this->unitA);
        $session = $this->signIn($barber);
        Passport::actingAs($this->owner);

        // Act
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();
        $login = $this->postJson('/api/login', ['email' => $barber->email, 'password' => 'password', 'slug' => 'marca']);
        $refresh = $this->postJson('/api/token/refresh', ['refresh_token' => $session['refresh_token']]);
        $this->app['auth']->forgetGuards();
        $oldAccessToken = $this->withToken($session['access_token'])->getJson('/api/me');

        // Assert
        $oldAccessToken->assertUnauthorized();
        $login->assertForbidden()->assertJsonPath('code', 'STAFF_INACTIVE');
        $refresh->assertForbidden()->assertJsonPath('code', 'STAFF_INACTIVE');
        $this->assertSame(0, RefreshToken::query()->where('user_id', $barber->id)->whereNull('revoked_at')->count());
        $this->assertSame(0, $barber->tokens()->where('revoked', false)->count());

        // Act: restore
        Passport::actingAs($this->owner);
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => true])->assertOk();

        $this->app['auth']->forgetGuards();

        // Assert: back in, all the way to a new session
        $newSession = $this->signIn($barber);
        $this->withToken($newSession['access_token'])->getJson('/api/me')->assertOk();
    }

    public function test_removed_barber_cannot_finish_a_login_started_before_removal(): void
    {
        // Arrange
        [$barber, $staff] = $this->barber($this->unitA);
        Notification::fake();
        $challengeId = $this->startLogin($barber);
        $this->sendCode($challengeId)->assertCreated();
        $code = $this->lastCodeSentTo($barber);
        Passport::actingAs($this->owner);
        $this->patchJson("/api/team/staff/{$staff->id}/active", ['active' => false])->assertOk();

        // Act
        $verify = $this->postJson('/api/two-factor/verify', ['challenge_id' => $challengeId, 'code' => $code]);

        // Assert
        $verify->assertStatus(410)->assertJsonPath('code', 'CHALLENGE_EXPIRED');
        $this->assertSame(0, $barber->tokens()->count());
        $this->assertSame(0, RefreshToken::query()->where('user_id', $barber->id)->count());
    }

    public function test_the_gate_alone_refuses_a_removed_barber_at_the_end_of_the_login(): void
    {
        // Arrange: a challenge left open (the revocation did not close it), the record removed afterwards
        [$barber, $staff] = $this->barber($this->unitA);
        Notification::fake();
        $challengeId = $this->startLogin($barber);
        $this->sendCode($challengeId)->assertCreated();
        $code = $this->lastCodeSentTo($barber);
        $staff->update(['active' => false]);

        // Act
        $verify = $this->postJson('/api/two-factor/verify', ['challenge_id' => $challengeId, 'code' => $code]);

        // Assert
        $verify->assertForbidden()->assertJsonPath('code', 'STAFF_INACTIVE');
        $this->assertSame(0, $barber->tokens()->count());
    }

    public function test_saving_inactive_again_on_an_already_inactive_record_keeps_the_active_barber_signed_in_elsewhere(): void
    {
        // Arrange: moved barber, old record (unit A) already inactive, active in unit B with a live session
        [$barber, $oldStaff] = $this->barber($this->unitA, active: false);
        $barber->update(['tenant_id' => $this->unitB->id]);
        $this->staffRow($barber, $this->unitB, active: true);
        $session = $this->signIn($barber->refresh());
        Passport::actingAs($this->owner);

        // Act
        $this->patchJson("/api/team/staff/{$oldStaff->id}/active", ['active' => false])->assertOk();
        $this->app['auth']->forgetGuards();
        $me = $this->withToken($session['access_token'])->getJson('/api/me');
        $refresh = $this->postJson('/api/token/refresh', ['refresh_token' => $session['refresh_token']]);

        // Assert
        $me->assertOk();
        $refresh->assertCreated();
    }

    public function test_a_wrong_password_of_a_removed_barber_still_looks_like_a_wrong_password(): void
    {
        // Arrange
        [$barber] = $this->barber($this->unitA, active: false);

        // Act
        $response = $this->postJson('/api/login', ['email' => $barber->email, 'password' => 'wrong-password', 'slug' => 'marca']);

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'INVALID_CREDENTIALS');
    }

    public function test_a_moved_barber_with_an_old_inactive_record_and_a_new_active_one_signs_in(): void
    {
        // Arrange
        [$barber, $oldStaff] = $this->barber($this->unitA, active: false);
        $barber->update(['tenant_id' => $this->unitB->id]);
        $this->staffRow($barber, $this->unitB, active: true);
        $session = $this->signIn($barber->refresh());

        // Act
        $login = $this->postJson('/api/login', ['email' => $barber->email, 'password' => 'password', 'slug' => 'marca-b']);
        $refresh = $this->postJson('/api/token/refresh', ['refresh_token' => $session['refresh_token']]);

        // Assert
        $login->assertCreated();
        $refresh->assertCreated();
        $this->assertFalse($oldStaff->refresh()->active);
    }

    public function test_the_owner_is_never_barred_even_with_an_inactive_own_record(): void
    {
        // Arrange
        $this->staffRow($this->owner, $this->unitA, active: false);
        $session = $this->signIn($this->owner);

        // Act
        $login = $this->postJson('/api/login', ['email' => $this->owner->email, 'password' => 'password', 'slug' => 'marca']);
        $refresh = $this->postJson('/api/token/refresh', ['refresh_token' => $session['refresh_token']]);

        // Assert
        $login->assertCreated();
        $refresh->assertCreated();
    }

    public function test_removing_a_record_of_unit_a_does_not_affect_a_barber_of_unit_b(): void
    {
        // Arrange
        [, $staffA] = $this->barber($this->unitA);
        [$barberB] = $this->barber($this->unitB);
        $sessionB = $this->signIn($barberB);
        Passport::actingAs($this->owner);

        // Act
        $this->patchJson("/api/team/staff/{$staffA->id}/active", ['active' => false])->assertOk();
        $login = $this->postJson('/api/login', ['email' => $barberB->email, 'password' => 'password', 'slug' => 'marca-b']);
        $refresh = $this->postJson('/api/token/refresh', ['refresh_token' => $sessionB['refresh_token']]);

        // Assert
        $login->assertCreated();
        $refresh->assertCreated();
    }

    /** @return array{0: User, 1: Staff} */
    private function barber(Tenant $unit, bool $active = true): array
    {
        $user = User::factory()->create(['tenant_id' => $unit->id, 'organization_id' => $this->brand->id, 'role' => UserRole::Barber]);

        return [$user, $this->staffRow($user, $unit, $active)];
    }

    private function staffRow(User $user, Tenant $unit, bool $active): Staff
    {
        return app(CurrentTenant::class)->run($unit->id, fn (): Staff => Staff::query()->create(['user_id' => $user->id, 'name' => $user->name, 'active' => $active]));
    }
}

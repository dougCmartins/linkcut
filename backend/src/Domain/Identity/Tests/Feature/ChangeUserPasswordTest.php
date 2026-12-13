<?php

declare(strict_types=1);

namespace Domain\Identity\Tests\Feature;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\RefreshToken;
use Domain\Identity\Models\User;
use Domain\Identity\Tests\Concerns\SignsIn;
use Domain\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** POST /api/me/password: the owner and the team barber change their own password (docs/planos/conta-e-acesso, AC1-AC8). */
final class ChangeUserPasswordTest extends TestCase
{
    use RefreshDatabase;
    use SignsIn;

    private const NEW_PASSWORD = 'new-secret-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparePassport();
    }

    public function test_owner_changes_password(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $oldHash = $owner->password;
        $session = $this->signIn($owner);

        // Act
        $response = $this->withToken($session['access_token'])->postJson('/api/me/password', $this->payload());
        $newLogin = $this->postJson('/api/login', ['email' => $owner->email, 'password' => self::NEW_PASSWORD, 'slug' => $this->slugOf($owner)]);
        $oldLogin = $this->postJson('/api/login', ['email' => $owner->email, 'password' => 'password', 'slug' => $this->slugOf($owner)]);

        // Assert
        $response->assertOk();
        $this->assertNotSame($oldHash, $owner->refresh()->password);
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $owner->password));
        $newLogin->assertCreated();
        $oldLogin->assertUnauthorized()->assertJsonPath('code', 'INVALID_CREDENTIALS');
    }

    public function test_barber_changes_only_own_password(): void
    {
        // Arrange
        $tenant = Tenant::factory()->create();
        $barber = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Barber]);
        $colleague = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Barber]);
        $colleagueHash = $colleague->password;
        $session = $this->signIn($barber);

        // Act
        $response = $this->withToken($session['access_token'])->postJson('/api/me/password', $this->payload());

        // Assert
        $response->assertOk();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $barber->refresh()->password));
        $this->assertSame($colleagueHash, $colleague->refresh()->password);
        $this->assertTrue(Hash::check('password', $colleague->password));
    }

    public function test_wrong_current_password_is_a_field_error_and_changes_nothing(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $oldHash = $owner->password;
        $session = $this->signIn($owner);

        // Act
        $response = $this->withToken($session['access_token'])
            ->postJson('/api/me/password', $this->payload(['current_password' => 'wrong-password']));
        $this->app['auth']->forgetGuards();
        $stillSignedIn = $this->withToken($session['access_token'])->getJson('/api/me');

        // Assert
        $response->assertUnprocessable()->assertJsonValidationErrors(['current_password']);
        $this->assertSame($oldHash, $owner->refresh()->password);
        $stillSignedIn->assertOk();
        $this->assertSame(1, RefreshToken::query()->whereNull('revoked_at')->count());
    }

    public function test_new_password_length_is_validated(): void
    {
        // Arrange
        $session = $this->signIn(User::factory()->create());

        // Act
        $tooShort = $this->withToken($session['access_token'])->postJson('/api/me/password', $this->payload(['password' => 'short12']));
        $tooLong = $this->withToken($session['access_token'])->postJson('/api/me/password', $this->payload(['password' => str_repeat('a', 73)]));
        $limit = $this->withToken($session['access_token'])->postJson('/api/me/password', $this->payload(['password' => str_repeat('a', 72)]));

        // Assert
        $tooShort->assertUnprocessable()->assertJsonValidationErrors(['password']);
        $tooLong->assertUnprocessable()->assertJsonValidationErrors(['password']);
        $limit->assertOk();
    }

    public function test_other_sessions_end_and_this_one_gets_a_new_session(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $thisDevice = $this->signIn($owner);
        $otherDevice = $this->signIn($owner);

        // Act
        $response = $this->withToken($thisDevice['access_token'])->postJson('/api/me/password', $this->payload());
        $fresh = $response->json();
        $this->app['auth']->forgetGuards();
        $otherAccess = $this->withToken($otherDevice['access_token'])->getJson('/api/me');
        $otherRefresh = $this->postJson('/api/token/refresh', ['refresh_token' => $otherDevice['refresh_token']]);
        $oldRefresh = $this->postJson('/api/token/refresh', ['refresh_token' => $thisDevice['refresh_token']]);
        $this->app['auth']->forgetGuards();
        $freshAccess = $this->withToken($fresh['access_token'])->getJson('/api/me');

        // Assert
        $response->assertOk()->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'refresh_token', 'refresh_expires_in', 'user']);
        $this->assertSame($owner->id, $fresh['user']['id']);
        $otherAccess->assertUnauthorized();
        $otherRefresh->assertUnauthorized();
        $oldRefresh->assertUnauthorized();
        $freshAccess->assertOk();
        $this->postJson('/api/token/refresh', ['refresh_token' => $fresh['refresh_token']])->assertCreated();
    }

    public function test_requires_authentication(): void
    {
        // Act
        $response = $this->postJson('/api/me/password', $this->payload());

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_wrong_attempts_are_throttled(): void
    {
        // Arrange
        $session = $this->signIn(User::factory()->create());
        $wrong = $this->payload(['current_password' => 'wrong-password']);

        // Act
        $statuses = [];
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $statuses[] = $this->withToken($session['access_token'])->postJson('/api/me/password', $wrong)->getStatusCode();
        }

        // Assert
        $this->assertSame([422, 422, 422, 422, 422, 429], $statuses);
    }

    public function test_log_has_no_secret(): void
    {
        // Arrange
        $owner = User::factory()->create();
        $session = $this->signIn($owner);
        Log::spy();
        Log::shouldReceive('channel')->andReturnSelf();

        // Act
        $this->withToken($session['access_token'])->postJson('/api/me/password', $this->payload())->assertOk();

        // Assert
        Log::shouldHaveReceived('info')->with('user_password_changed', ['user_id' => $owner->id]);
    }

    /** @param array<string, string> $override */
    private function payload(array $override = []): array
    {
        return array_merge(['current_password' => 'password', 'password' => self::NEW_PASSWORD], $override);
    }
}

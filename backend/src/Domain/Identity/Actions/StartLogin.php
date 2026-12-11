<?php

declare(strict_types=1);

namespace Domain\Identity\Actions;

use Domain\Identity\Contracts\StaffAccessGate;
use Domain\Identity\Data\LoginChallengeData;
use Domain\Identity\Data\LoginData;
use Domain\Identity\Data\TwoFactorDestinationData;
use Domain\Identity\Enums\TwoFactorChannel;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Exceptions\InvalidCredentialsException;
use Domain\Identity\Exceptions\StaffInactiveException;
use Domain\Identity\Models\TwoFactorChallenge;
use Domain\Identity\Models\User;
use Domain\Identity\Support\ContactMask;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

/**
 * Step 1 of sign-in: checks the password and opens a 2FA challenge (no session yet). From a barbershop's page, only
 * that barbershop is accepted (`$tenantId`), plus the owner of its brand (`$organizationId`, every unit is hers):
 * a wrong page fails like a wrong password, so nobody learns which e-mails exist. From linkcut's own sign-in
 * (`$anyBarbershop`), the account's barbershop is used.
 */
final class StartLogin
{
    /** Compared when the e-mail does not exist, so both failures take the same time. */
    private static ?string $dummyHash = null;

    public function __construct(private readonly StaffAccessGate $staffAccess) {}

    public function handle(LoginData $data, ?int $tenantId, bool $anyBarbershop = false, ?int $organizationId = null): LoginChallengeData
    {
        $user = User::query()->where('email', mb_strtolower($data->email))->first();
        $passwordMatches = Hash::check($data->password, $user?->password ?? self::dummyHash());

        $isBrandOwner = $organizationId !== null && $user?->role === UserRole::Owner && $user->organization_id === $organizationId;
        $isOtherBarbershop = ! $anyBarbershop && $user?->tenant_id !== $tenantId && ! $isBrandOwner;
        if (! $user || ! $passwordMatches || $isOtherBarbershop) {
            Log::channel('security')->warning('login_failed', ['email' => ContactMask::email($data->email)]);
            throw new InvalidCredentialsException;
        }
        // Only after the password is right, so a stranger cannot tell who was removed. The brand owner is never barred.
        if ($user->role !== UserRole::Owner && $user->tenant_id !== null && $this->staffAccess->isRemoved($user->id, $user->tenant_id)) {
            Log::channel('security')->warning('login_refused_staff_inactive', ['user_id' => $user->id, 'tenant_id' => $user->tenant_id]);
            throw new StaffInactiveException;
        }

        $challenge = TwoFactorChallenge::query()->create([
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes((int) config('identity.two_factor.challenge_ttl_minutes')),
            'attempts' => 0,
            'sends' => 0,
        ]);

        Log::info('login_password_accepted', ['user_id' => $user->id, 'tenant_id' => $user->tenant_id]);

        return new LoginChallengeData(
            challenge_id: $challenge->id,
            // A saved SMS preference is ignored while SMS is off (the code goes by e-mail).
            preferred_channel: in_array($user->two_factor_channel, $user->availableTwoFactorChannels(), true) ? $user->two_factor_channel : null,
            destinations: new DataCollection(TwoFactorDestinationData::class, $this->destinations($user)),
        );
    }

    private static function dummyHash(): string
    {
        return self::$dummyHash ??= Hash::make(Str::random(32));
    }

    /** @return list<TwoFactorDestinationData> */
    private function destinations(User $user): array
    {
        $destinations = [new TwoFactorDestinationData(TwoFactorChannel::Email, ContactMask::email($user->email))];
        if ($user->canReceiveSms()) {
            $destinations[] = new TwoFactorDestinationData(TwoFactorChannel::Sms, ContactMask::phone($user->phone));
        }

        return $destinations;
    }
}

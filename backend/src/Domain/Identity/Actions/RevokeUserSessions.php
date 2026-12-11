<?php

declare(strict_types=1);

namespace Domain\Identity\Actions;

use Domain\Identity\Data\UserIdData;
use Domain\Identity\Models\RefreshToken;
use Domain\Identity\Models\TwoFactorChallenge;
use Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Ends every session of a user: all access tokens and every active refresh token and open 2FA challenge (D5: a removed barber loses access). */
final class RevokeUserSessions
{
    public function handle(UserIdData $data): void
    {
        DB::transaction(function () use ($data): void {
            User::query()->findOrFail($data->user_id)->tokens()->update(['revoked' => true]);
            RefreshToken::query()->where('user_id', $data->user_id)->active()->update(['revoked_at' => now()]);
            // A login started before the removal cannot be finished with its code.
            TwoFactorChallenge::query()->where('user_id', $data->user_id)->whereNull('consumed_at')->update(['consumed_at' => now(), 'code_hash' => null]);
        });

        Log::channel('security')->info('user_sessions_revoked', ['user_id' => $data->user_id]);
    }
}

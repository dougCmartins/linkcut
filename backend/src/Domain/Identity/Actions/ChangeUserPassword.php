<?php

declare(strict_types=1);

namespace Domain\Identity\Actions;

use Domain\Identity\Data\IssueSessionData;
use Domain\Identity\Data\SessionData;
use Domain\Identity\Data\UserIdData;
use Domain\Identity\Data\UserPasswordChangeData;
use Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * The signed-in barber or owner sets a new password after confirming the current one. A wrong current password is a
 * field error (422), not a 401, so the SPA does not take it for an expired session. Every session of the user ends
 * (other devices, a stolen token) and this device gets a new one, so it stays signed in.
 */
final class ChangeUserPassword
{
    public function __construct(
        private readonly RevokeUserSessions $revokeSessions,
        private readonly IssueSession $issueSession,
    ) {}

    public function handle(UserPasswordChangeData $data): SessionData
    {
        /** @var User $user */
        $user = auth('api')->user();
        if (! Hash::check($data->current_password, (string) $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'current_password']);
        }

        $session = DB::transaction(function () use ($user, $data): SessionData {
            $user->update(['password' => $data->password]);
            $this->revokeSessions->handle(new UserIdData(user_id: $user->id));

            return $this->issueSession->handle(new IssueSessionData(user_id: $user->id));
        });
        Log::channel('security')->info('user_password_changed', ['user_id' => $user->id]);

        return $session;
    }
}

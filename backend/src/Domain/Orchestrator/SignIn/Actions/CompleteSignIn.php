<?php

declare(strict_types=1);

namespace Domain\Orchestrator\SignIn\Actions;

use Domain\Identity\Actions\IssueSession;
use Domain\Identity\Actions\VerifyTwoFactorCode;
use Domain\Identity\Contracts\StaffAccessGate;
use Domain\Identity\Data\IssueSessionData;
use Domain\Identity\Data\SessionData;
use Domain\Identity\Data\VerifyTwoFactorCodeData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Exceptions\StaffInactiveException;
use Domain\Identity\Models\User;
use Domain\Tenant\Actions\EnsureTenantIsActive;
use Domain\Tenant\Data\TenantIdData;
use Illuminate\Support\Facades\Log;

/**
 * Last step of sign-in, across domains: right code (Identity) → tenant still
 * active (Tenant) → not removed from the unit (Team, via the gate) → session (Identity). No model here, only Actions.
 */
final class CompleteSignIn
{
    public function __construct(
        private readonly VerifyTwoFactorCode $verifyTwoFactorCode,
        private readonly EnsureTenantIsActive $ensureTenantIsActive,
        private readonly IssueSession $issueSession,
        private readonly StaffAccessGate $staffAccess,
    ) {}

    public function handle(VerifyTwoFactorCodeData $data): SessionData
    {
        $verified = $this->verifyTwoFactorCode->handle($data);
        $this->ensureTenantIsActive->handle(new TenantIdData(tenant_id: $verified->tenant_id));
        // A barber removed after typing the password is refused here too (the owner is never barred, as in StartLogin).
        $role = User::query()->whereKey($verified->user_id)->value('role');
        if ($role !== UserRole::Owner && $this->staffAccess->isRemoved($verified->user_id, $verified->tenant_id)) {
            Log::channel('security')->warning('login_refused_staff_inactive', ['user_id' => $verified->user_id, 'tenant_id' => $verified->tenant_id]);
            throw new StaffInactiveException;
        }
        $session = $this->issueSession->handle(new IssueSessionData(user_id: $verified->user_id));

        Log::info('user_authenticated', ['user_id' => $verified->user_id, 'tenant_id' => $verified->tenant_id]);

        return $session;
    }
}

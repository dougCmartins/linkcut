<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Team\Actions\FindStaffPermissionsForUser;
use Domain\Team\Enums\CommissionView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barbers without see_prices must not receive money fields on API responses (decision 0001 P3).
 * Exception: on their own commission routes, the barber sees their commission as the owner chose (none, only the
 * final value, or everything).
 * Lives in App (not a domain) so it can call Team without breaking ArchitectureTest.
 */
final class RedactMoneyForStaff
{
    /** Routes that answer the barber's own commission. */
    private const OWN_COMMISSION_ROUTES = 'commission.own.*';

    /** Their commission, on those routes only. */
    private const OWN_COMMISSION_KEYS = ['amount_in_cents', 'total_amount_in_cents'];

    public function __construct(private readonly FindStaffPermissionsForUser $permissions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if (! $user instanceof User || $user->role !== UserRole::Barber) {
            return $response;
        }
        if (! $response instanceof JsonResponse) {
            return $response;
        }

        $perms = $this->permissions->handle($user->id);
        if ($perms?->see_prices) {
            return $response;
        }

        $payload = $response->getData(true);
        if (! is_array($payload)) {
            return $response;
        }

        // Their own commission is shown as the owner chose (30/11): "full" shows every value of it (base and discounts
        // included), "final" only what they get.
        if ($request->routeIs(self::OWN_COMMISSION_ROUTES)) {
            $view = $perms?->commissionView();
            if ($view === CommissionView::Full) {
                return $response;
            }
            $keep = $view === CommissionView::Final ? self::OWN_COMMISSION_KEYS : [];
        }
        $response->setData($this->redact($payload, $keep ?? []));

        return $response;
    }

    /**
     * @param  array<mixed>  $data
     * @param  list<string>  $keep  money keys left as they are
     * @return array<mixed>
     */
    private function redact(array $data, array $keep): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isMoneyKey($key) && ! in_array($key, $keep, true)) {
                $out[$key] = null;

                continue;
            }
            $out[$key] = is_array($value) ? $this->redact($value, $keep) : $value;
        }

        return $out;
    }

    private function isMoneyKey(string $key): bool
    {
        $key = strtolower($key);

        return str_ends_with($key, '_in_cents')
            || str_contains($key, 'price')
            || str_contains($key, 'revenue')
            || str_contains($key, 'cost')
            || str_contains($key, 'total')
            || str_contains($key, 'amount')
            || str_contains($key, 'commission');
    }
}

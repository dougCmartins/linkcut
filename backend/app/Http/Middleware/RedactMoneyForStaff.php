<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Team\Actions\FindStaffPermissionsForUser;
use Domain\Team\Data\StaffPermissionsData;
use Domain\Team\Enums\CommissionView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barbers without see_prices must not receive money fields on API responses (decision 0001 P3).
 * Lives in App (not a domain) so it can call Team without breaking ArchitectureTest.
 *
 * Money keys are matched by name (fail-safe: an unknown money field is hidden, never leaked).
 * The only exception is an explicit allow-list of response paths per route, for what a
 * permission grants on its own: see_own_commission shows the barber's own commission
 * amounts, while price and base stay hidden without see_prices. On those routes the owner's
 * "Comissão que ele vê" (30/11, docs/decisoes/0003) set to "full" shows every value of it.
 */
final class RedactMoneyForStaff
{
    /**
     * Route URI => permission => response paths kept visible ("*" matches any list index).
     *
     * @var array<string, array<string, list<string>>>
     */
    private const ALLOWED_PATHS = [
        'api/finance/commission/report' => [
            'see_own_commission' => ['total_amount_in_cents', 'entries.*.amount_in_cents'],
        ],
        'api/finance/commission/previous-units' => [
            'see_own_commission' => ['*.total_amount_in_cents', '*.entries.*.amount_in_cents'],
        ],
    ];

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

        $uri = $request->route()?->uri();
        if ($uri !== null && isset(self::ALLOWED_PATHS[$uri]) && $perms?->commissionView() === CommissionView::Full) {
            return $response;
        }

        $payload = $response->getData(true);
        if (! is_array($payload)) {
            return $response;
        }

        $response->setData($this->redact($payload, $this->allowedPaths($request, $perms), ''));

        return $response;
    }

    /** @return list<string> */
    private function allowedPaths(Request $request, ?StaffPermissionsData $perms): array
    {
        $uri = $request->route()?->uri();
        if ($perms === null || $uri === null || ! isset(self::ALLOWED_PATHS[$uri])) {
            return [];
        }

        $paths = [];
        foreach (self::ALLOWED_PATHS[$uri] as $permission => $allowed) {
            if ($perms->{$permission} === true) {
                $paths = [...$paths, ...$allowed];
            }
        }

        return $paths;
    }

    /**
     * @param  array<mixed>  $data
     * @param  list<string>  $allowed
     * @return array<mixed>
     */
    private function redact(array $data, array $allowed, string $prefix): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $segment = is_int($key) ? '*' : (string) $key;
            $path = $prefix === '' ? $segment : $prefix.'.'.$segment;
            if (is_string($key) && $this->isMoneyKey($key) && ! in_array($path, $allowed, true)) {
                $out[$key] = null;

                continue;
            }
            $out[$key] = is_array($value) ? $this->redact($value, $allowed, $path) : $value;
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

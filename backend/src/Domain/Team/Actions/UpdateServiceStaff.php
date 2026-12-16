<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\ServiceStaffData;
use Domain\Team\Data\UpdateServiceStaffData;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sets which active barbers do a service. Links of other services stay; links of inactive barbers are never touched.
 * Refuses to leave an active barber with no service at all (a barber with no link would "do everything").
 */
final class UpdateServiceStaff
{
    public function handle(int $serviceId, UpdateServiceStaffData $data): ServiceStaffData
    {
        $wanted = array_values(array_unique(array_map('intval', $data->staff_ids)));
        sort($wanted);

        DB::transaction(function () use ($serviceId, $wanted): void {
            $activeIds = Staff::query()->where('active', true)->pluck('id')->map(fn ($id): int => (int) $id)->all();
            if (array_diff($wanted, $activeIds) !== []) {
                throw new StaffNotFoundException;
            }

            $links = StaffService::query()->whereIn('staff_id', $activeIds)->get(['staff_id', 'service_id'])->groupBy('staff_id');
            $missing = [];
            $toRemove = [];
            foreach ($activeIds as $staffId) {
                $current = ($links->get($staffId) ?? collect())->pluck('service_id')->map(fn ($id): int => (int) $id)->all();
                $has = in_array($serviceId, $current, true);
                $wantsIt = in_array($staffId, $wanted, true);
                $remaining = $wantsIt ? count($current) + ($has ? 0 : 1) : count($current) - ($has ? 1 : 0);
                if ($remaining < 1) {
                    throw ValidationException::withMessages(['staff_ids' => 'last_service']);
                }
                if ($wantsIt && ! $has) {
                    $missing[] = $staffId;
                }
                if (! $wantsIt && $has) {
                    $toRemove[] = $staffId;
                }
            }

            if ($toRemove !== []) {
                StaffService::query()->where('service_id', $serviceId)->whereIn('staff_id', $toRemove)->delete();
            }
            foreach ($missing as $staffId) {
                StaffService::query()->create(['staff_id' => $staffId, 'service_id' => $serviceId]);
            }
        });

        return new ServiceStaffData(service_id: $serviceId, staff_ids: $wanted);
    }
}

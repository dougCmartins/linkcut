<?php

declare(strict_types=1);

namespace Domain\Team\Support;

use Illuminate\Support\Facades\DB;

/** Copies unit hours/services onto a staff member (or attaches one service to every staff of the unit). */
final class SeedStaffSchedule
{
    public static function forStaff(int $tenantId, int $staffId): void
    {
        $now = now();

        if (! DB::table('staff_business_hours')->where('staff_id', $staffId)->exists()) {
            $hours = DB::table('business_hours')->where('tenant_id', $tenantId)->get();
            foreach ($hours as $hour) {
                DB::table('staff_business_hours')->insert([
                    'tenant_id' => $tenantId,
                    'staff_id' => $staffId,
                    'weekday' => $hour->weekday,
                    'is_open' => $hour->is_open,
                    'opens_at' => $hour->opens_at,
                    'closes_at' => $hour->closes_at,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $existing = DB::table('staff_services')->where('staff_id', $staffId)->pluck('service_id')->all();
        $serviceIds = self::servicesForNewStaff($tenantId, $staffId);
        foreach ($serviceIds as $serviceId) {
            if (in_array($serviceId, $existing, true)) {
                continue;
            }
            DB::table('staff_services')->insert([
                'staff_id' => $staffId,
                'service_id' => $serviceId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Services a new barber starts with: only those every other active barber (with links) does, so an
     * exclusive service stays exclusive; every service of the unit when there is no such barber.
     *
     * @return list<int>
     */
    private static function servicesForNewStaff(int $tenantId, int $staffId): array
    {
        /** @var list<int> $all */
        $all = DB::table('services')->where('tenant_id', $tenantId)->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $links = DB::table('staff_services')
            ->join('staff', 'staff.id', '=', 'staff_services.staff_id')
            ->where('staff.tenant_id', $tenantId)
            ->where('staff.active', true)
            ->where('staff.id', '!=', $staffId)
            ->get(['staff_services.staff_id', 'staff_services.service_id'])
            ->groupBy('staff_id')
            ->map(fn ($rows): array => $rows->pluck('service_id')->map(fn ($id): int => (int) $id)->all());

        if ($links->isEmpty()) {
            return $all;
        }

        $shared = array_values(array_intersect($all, ...$links->values()->all()));

        // Nothing in common: attach all rather than leave the barber without links (that means "does everything").
        return $shared === [] ? $all : $shared;
    }

    public static function attachServiceToAllStaff(int $tenantId, int $serviceId): void
    {
        $now = now();
        $staffIds = DB::table('staff')->where('tenant_id', $tenantId)->pluck('id');
        foreach ($staffIds as $staffId) {
            $exists = DB::table('staff_services')
                ->where('staff_id', $staffId)
                ->where('service_id', $serviceId)
                ->exists();
            if ($exists) {
                continue;
            }
            DB::table('staff_services')->insert([
                'staff_id' => $staffId,
                'service_id' => $serviceId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}

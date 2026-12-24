<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Carbon\CarbonImmutable;
use Domain\Team\Data\CreateStaffHourOverrideData;
use Domain\Team\Data\StaffHourOverrideData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\HourOverrideOverlapException;
use Domain\Team\Exceptions\StaffNotFoundException;
use Domain\Team\Models\Staff;
use Domain\Team\Models\StaffHourOverride;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Creates an hours override; a period that crosses another one of the same barber is refused (adjacent periods pass). */
final class CreateStaffHourOverride
{
    public function handle(StaffIdData $staff, CreateStaffHourOverrideData $data): StaffHourOverrideData
    {
        $this->ensureValidPeriod($data);
        if ($data->is_open) {
            $this->ensureValidHours($data);
        }

        $override = DB::transaction(function () use ($staff, $data): StaffHourOverride {
            // Locks the staff row so two overrides of the same barber are checked one after the other.
            $member = Staff::query()->whereKey($staff->id)->lockForUpdate()->first() ?? throw new StaffNotFoundException;

            $overlaps = StaffHourOverride::query()
                ->where('staff_id', $member->id)
                ->where('starts_on', '<=', $data->ends_on)
                ->where('ends_on', '>=', $data->starts_on)
                ->exists();
            if ($overlaps) {
                throw new HourOverrideOverlapException;
            }

            return StaffHourOverride::query()->create([
                'staff_id' => $member->id,
                'starts_on' => $data->starts_on,
                'ends_on' => $data->ends_on,
                'is_open' => $data->is_open,
                'opens_at' => $data->is_open ? $data->opens_at : null,
                'closes_at' => $data->is_open ? $data->closes_at : null,
                'break_starts_at' => $data->is_open ? $data->break_starts_at : null,
                'break_ends_at' => $data->is_open ? $data->break_ends_at : null,
                'note' => $data->note !== null ? trim($data->note) : null,
            ]);
        });

        return new StaffHourOverrideData(
            id: $override->id,
            staff_id: $override->staff_id,
            starts_on: $data->starts_on,
            ends_on: $data->ends_on,
            is_open: $override->is_open,
            opens_at: $override->opens_at,
            closes_at: $override->closes_at,
            break_starts_at: $override->break_starts_at,
            break_ends_at: $override->break_ends_at,
            note: $override->note,
        );
    }

    private function ensureValidPeriod(CreateStaffHourOverrideData $data): void
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $data->starts_on);
        $end = CarbonImmutable::createFromFormat('!Y-m-d', $data->ends_on);
        if ($end > $start->addDays(CreateStaffHourOverrideData::MAX_DAYS)) {
            throw ValidationException::withMessages(['ends_on' => 'period_too_long']);
        }
    }

    /** Both times, closing after opening; the break is both times or none and, when given, sits inside the working period. */
    private function ensureValidHours(CreateStaffHourOverrideData $data): void
    {
        if ($data->opens_at === null || $data->closes_at === null) {
            throw ValidationException::withMessages(['opens_at' => 'required_if']);
        }
        if ($data->closes_at <= $data->opens_at) {
            throw ValidationException::withMessages(['closes_at' => 'after']);
        }

        $breakStart = $data->break_starts_at;
        $breakEnd = $data->break_ends_at;
        if ($breakStart === null && $breakEnd === null) {
            return;
        }
        if ($breakStart === null || $breakEnd === null) {
            throw ValidationException::withMessages(['break_ends_at' => 'required_with']);
        }
        if ($breakEnd <= $breakStart || $breakStart <= $data->opens_at || $breakEnd >= $data->closes_at) {
            throw ValidationException::withMessages(['break_starts_at' => 'within_hours']);
        }
    }
}

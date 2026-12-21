<?php

declare(strict_types=1);

namespace Domain\Team\Actions;

use Domain\Team\Data\AgendaStaffData;
use Domain\Team\Models\Staff;

/**
 * Who is a column of the agenda grid on a day, in one query: the barbers of the unit that are bookable that day (same
 * rule as `ListActiveStaffForServices`, without the service filter: active and bookable on the day, or lent out and
 * already back by it) plus `$alsoIds` (who has a booking that day), which come even when deactivated or removed, flagged
 * `works_on_day = false` (docs/planos/agenda-em-grade R2, R3).
 */
final class ListAgendaStaff
{
    /**
     * @param  list<int>  $alsoIds
     * @return list<AgendaStaffData> ordered by id
     */
    public function handle(string $date, array $alsoIds = []): array
    {
        $works = fn ($query) => $query
            ->where(fn ($active) => $active->where('active', true)->bookableOn($date))
            ->orWhere(fn ($lent) => $lent->lentOut($date));

        // The same criterion, compiled once more as a column, so the flag comes from the one query.
        $criterion = Staff::withoutGlobalScopes()->where($works)->getQuery();
        $worksSql = substr($criterion->getGrammar()->compileWheres($criterion), strlen('where '));

        return Staff::query()
            ->select('staff.id', 'staff.name', 'staff.user_id')
            ->selectRaw("({$worksSql}) as works_on_day", $criterion->getBindings())
            ->where(fn ($query) => $query->where($works)->orWhereIn('staff.id', $alsoIds))
            ->orderBy('staff.id')
            ->get()
            ->map(fn (Staff $staff): AgendaStaffData => new AgendaStaffData(
                id: (int) $staff->id,
                name: (string) $staff->name,
                user_id: $staff->user_id === null ? null : (int) $staff->user_id,
                works_on_day: (bool) $staff->getAttribute('works_on_day'),
            ))
            ->all();
    }
}

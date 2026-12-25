<?php

namespace App\Modules\Months\Support;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Months\Models\ClosedMonth;
use App\Modules\Months\Models\MonthChange;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class MonthLock
{
    /**
     * @param  list<string>  $dates
     * @return list<ClosedMonth>
     */
    public function closedMonthsFor(array $dates): array
    {
        $keys = [];
        foreach ($dates as $date) {
            if ($date === '') {
                continue;
            }
            $day = Carbon::parse($date, 'Asia/Colombo');
            $keys[$day->year.'-'.$day->month] = [$day->year, $day->month];
        }

        if ($keys === []) {
            return [];
        }

        $months = ClosedMonth::query()
            ->whereNull('reopened_at')
            ->where(function ($query) use ($keys): void {
                foreach ($keys as [$year, $month]) {
                    $query->orWhere(function ($inner) use ($year, $month): void {
                        $inner->where('year', $year)->where('month', $month);
                    });
                }
            })
            ->lockForUpdate()
            ->get();

        return array_values($months->all());
    }

    /**
     * @param  list<string>  $dates
     * @return array{reason: string|null, months: list<ClosedMonth>}
     */
    public function guard(User $user, array $dates, ?string $reason): array
    {
        $months = $this->closedMonthsFor($dates);
        if ($months === []) {
            return ['reason' => null, 'months' => []];
        }

        abort_unless($user->can(StaffPermission::MonthsClose->value), 403);

        $trimmed = trim((string) $reason);
        if ($trimmed === '') {
            throw ValidationException::withMessages([
                'reason' => ['This month is closed. Enter a reason.'],
            ]);
        }

        return ['reason' => $trimmed, 'months' => $months];
    }

    /**
     * @param  list<ClosedMonth>  $months
     */
    public function listChange(
        User $user,
        array $months,
        string $recordType,
        string $recordId,
        string $action,
        ?string $reason,
    ): void {
        if ($months === [] || $reason === null || $reason === '') {
            return;
        }

        foreach ($months as $month) {
            MonthChange::query()->create([
                'closed_month_id' => $month->id,
                'record_type' => $recordType,
                'record_id' => $recordId,
                'action' => $action,
                'reason' => $reason,
                'actor_id' => $user->id,
                'created_at' => now(),
            ]);
        }
    }
}

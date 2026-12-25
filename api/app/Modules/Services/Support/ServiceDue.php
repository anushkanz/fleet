<?php

namespace App\Modules\Services\Support;

use Illuminate\Support\Carbon;

class ServiceDue
{
    public const WARNING_DAYS = 7;

    public const WARNING_KM = 1000;

    public const GRACE_DAYS = 7;

    public const GRACE_KM = 1000;

    /**
     * @return array{
     *     due_on: string,
     *     due_mileage: int,
     *     status: 'ok'|'warning'|'due'|'overdue',
     *     blocked: bool
     * }
     */
    public static function forPlan(
        string $lastServicedOn,
        int $lastServicedMileage,
        int $intervalMonths,
        int $intervalKm,
        string $today,
        int $currentMileage,
    ): array {
        $dueOn = Carbon::parse($lastServicedOn)->addMonthsNoOverflow($intervalMonths)->toDateString();
        $dueMileage = $lastServicedMileage + $intervalKm;
        $due = $today >= $dueOn || $currentMileage >= $dueMileage;

        if ($due) {
            $graceEndsOn = Carbon::parse($dueOn)->addDays(self::GRACE_DAYS)->toDateString();
            $graceEndsMileage = $dueMileage + self::GRACE_KM;
            $overdue = $today > $graceEndsOn || $currentMileage > $graceEndsMileage;

            return [
                'due_on' => $dueOn,
                'due_mileage' => $dueMileage,
                'status' => $overdue ? 'overdue' : 'due',
                'blocked' => $overdue,
            ];
        }

        $daysUntil = (int) Carbon::parse($today)->diffInDays(Carbon::parse($dueOn), false);
        $kmUntil = $dueMileage - $currentMileage;
        $warning = $daysUntil <= self::WARNING_DAYS || $kmUntil <= self::WARNING_KM;

        return [
            'due_on' => $dueOn,
            'due_mileage' => $dueMileage,
            'status' => $warning ? 'warning' : 'ok',
            'blocked' => false,
        ];
    }
}

<?php

namespace App\Modules\Parts\Support;

use Illuminate\Support\Carbon;

class PartLife
{
    public const REMINDER_DAYS = 7;

    public const REMINDER_KM = 1000;

    /**
     * @return array{
     *     end_on: string,
     *     end_mileage: int,
     *     status: 'ok'|'warning'|'due'
     * }
     */
    public static function forPart(
        string $fittedOn,
        int $fittedMileage,
        int $lifeMonths,
        int $lifeKm,
        string $today,
        int $currentMileage,
    ): array {
        $endOn = Carbon::parse($fittedOn)->addMonthsNoOverflow($lifeMonths)->toDateString();
        $endMileage = $fittedMileage + $lifeKm;
        $due = $today >= $endOn || $currentMileage >= $endMileage;

        if ($due) {
            return [
                'end_on' => $endOn,
                'end_mileage' => $endMileage,
                'status' => 'due',
            ];
        }

        $daysUntil = (int) Carbon::parse($today)->diffInDays(Carbon::parse($endOn), false);
        $kmUntil = $endMileage - $currentMileage;
        $warning = $daysUntil <= self::REMINDER_DAYS || $kmUntil <= self::REMINDER_KM;

        return [
            'end_on' => $endOn,
            'end_mileage' => $endMileage,
            'status' => $warning ? 'warning' : 'ok',
        ];
    }
}

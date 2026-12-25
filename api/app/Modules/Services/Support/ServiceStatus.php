<?php

namespace App\Modules\Services\Support;

use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Carbon;

class ServiceStatus
{
    /**
     * @return array{status: 'ok'|'warning'|'due'|'overdue', blocked: bool}
     */
    public static function forVehicle(Vehicle $vehicle): array
    {
        $today = Carbon::now(config('app.business_timezone'))->toDateString();
        $plans = $vehicle->relationLoaded('servicePlans')
            ? $vehicle->servicePlans
            : $vehicle->servicePlans()->whereNull('cancelled_at')->get();

        $status = 'ok';
        $blocked = false;

        foreach ($plans as $plan) {
            if ($plan->isCancelled()) {
                continue;
            }

            $due = ServiceDue::forPlan(
                $plan->last_serviced_on->toDateString(),
                $plan->last_serviced_mileage,
                $plan->interval_months,
                $plan->interval_km,
                $today,
                $vehicle->current_mileage,
            );

            $status = self::worse($status, $due['status']);
            $blocked = $blocked || $due['blocked'];
        }

        return ['status' => $status, 'blocked' => $blocked];
    }

    public static function blocks(Vehicle $vehicle): bool
    {
        return self::forVehicle($vehicle)['blocked'];
    }

    /**
     * @param  'ok'|'warning'|'due'|'overdue'  $current
     * @param  'ok'|'warning'|'due'|'overdue'  $next
     * @return 'ok'|'warning'|'due'|'overdue'
     */
    private static function worse(string $current, string $next): string
    {
        $rank = ['ok' => 0, 'warning' => 1, 'due' => 2, 'overdue' => 3];

        return $rank[$next] > $rank[$current] ? $next : $current;
    }
}

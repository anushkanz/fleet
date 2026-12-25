<?php

namespace App\Modules\Services\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Services\Models\ServicePlan;
use App\Modules\Services\Models\ServiceTypePlan;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Carbon;

class ApplyTypeServicePlans
{
    public function __construct(private readonly RecordHistory $history) {}

    public function forVehicle(Vehicle $vehicle): void
    {
        if ($vehicle->isCancelled()) {
            return;
        }

        $today = Carbon::now(config('app.business_timezone'))->toDateString();
        $typePlans = ServiceTypePlan::query()
            ->where('vehicle_type_id', $vehicle->vehicle_type_id)
            ->whereNull('cancelled_at')
            ->orderBy('id')
            ->get();

        foreach ($typePlans as $typePlan) {
            $exists = ServicePlan::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('name', $typePlan->name)
                ->whereNull('cancelled_at')
                ->exists();

            if ($exists) {
                continue;
            }

            $plan = ServicePlan::query()->create([
                'vehicle_id' => $vehicle->id,
                'service_type_plan_id' => $typePlan->id,
                'name' => $typePlan->name,
                'interval_km' => $typePlan->interval_km,
                'interval_months' => $typePlan->interval_months,
                'started_on' => $today,
                'started_mileage' => $vehicle->current_mileage,
                'last_serviced_on' => $today,
                'last_serviced_mileage' => $vehicle->current_mileage,
            ]);
            $plan->load(['vehicle', 'typePlan']);
            $this->history->handle('service_plan', (string) $plan->ulid, 'created', null, $this->planSnapshot($plan));
        }
    }

    public function forTypePlan(ServiceTypePlan $typePlan): void
    {
        $vehicles = Vehicle::query()
            ->where('vehicle_type_id', $typePlan->vehicle_type_id)
            ->whereNull('cancelled_at')
            ->orderBy('id')
            ->get();

        foreach ($vehicles as $vehicle) {
            $this->forVehicle($vehicle);
        }
    }

    /** @return array<string, mixed> */
    public function planSnapshot(ServicePlan $plan): array
    {
        return [
            'vehicle' => $plan->vehicle->ulid,
            'type_plan' => $plan->typePlan?->ulid,
            'name' => $plan->name,
            'interval_km' => $plan->interval_km,
            'interval_months' => $plan->interval_months,
            'started_on' => $plan->started_on->toDateString(),
            'started_mileage' => $plan->started_mileage,
            'last_serviced_on' => $plan->last_serviced_on->toDateString(),
            'last_serviced_mileage' => $plan->last_serviced_mileage,
            'cancelled' => $plan->isCancelled(),
        ];
    }
}

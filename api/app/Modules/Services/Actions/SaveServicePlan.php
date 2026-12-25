<?php

namespace App\Modules\Services\Actions;

use App\Modules\Expenses\Support\ExpenseLookups;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Services\Models\ServicePlan;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveServicePlan
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly ExpenseLookups $lookups,
        private readonly ApplyTypeServicePlans $apply,
    ) {}

    /**
     * @param  array{vehicle: string, name: string, interval_km: int, interval_months: int, last_serviced_on: string, last_serviced_mileage: int}  $input
     */
    public function create(array $input): ServicePlan
    {
        return DB::transaction(function () use ($input): ServicePlan {
            $vehicle = $this->lookups->vehicle($input['vehicle']);
            $vehicle = Vehicle::query()->whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $this->assertVehicleOpen($vehicle);
            $this->assertNameFree($vehicle->id, $input['name']);
            $this->assertMileage($vehicle, $input['last_serviced_mileage']);

            $plan = ServicePlan::query()->create([
                'vehicle_id' => $vehicle->id,
                'name' => $input['name'],
                'interval_km' => $input['interval_km'],
                'interval_months' => $input['interval_months'],
                'started_on' => $input['last_serviced_on'],
                'started_mileage' => $input['last_serviced_mileage'],
                'last_serviced_on' => $input['last_serviced_on'],
                'last_serviced_mileage' => $input['last_serviced_mileage'],
            ]);
            $plan->load(['vehicle', 'typePlan']);
            $this->history->handle('service_plan', (string) $plan->ulid, 'created', null, $this->apply->planSnapshot($plan));

            return $plan;
        });
    }

    /**
     * @param  array{vehicle: string, name: string, interval_km: int, interval_months: int, last_serviced_on: string, last_serviced_mileage: int}  $input
     */
    public function update(ServicePlan $plan, array $input): ServicePlan
    {
        return DB::transaction(function () use ($plan, $input): ServicePlan {
            $plan = ServicePlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $plan->load(['vehicle', 'typePlan', 'records']);
            $this->assertEditable($plan);

            $vehicle = $this->lookups->vehicle($input['vehicle']);
            if ($vehicle->id !== $plan->vehicle_id) {
                throw ValidationException::withMessages([
                    'vehicle' => ['A service plan stays on the vehicle it was set for.'],
                ]);
            }
            $this->assertVehicleOpen($plan->vehicle);
            $this->assertNameFree($plan->vehicle_id, $input['name'], $plan->id);
            $this->assertMileage($plan->vehicle, $input['last_serviced_mileage']);

            $old = $this->apply->planSnapshot($plan);
            $plan->fill([
                'name' => $input['name'],
                'interval_km' => $input['interval_km'],
                'interval_months' => $input['interval_months'],
            ]);

            if ($plan->records->whereNull('cancelled_at')->isEmpty()) {
                $plan->fill([
                    'started_on' => $input['last_serviced_on'],
                    'started_mileage' => $input['last_serviced_mileage'],
                    'last_serviced_on' => $input['last_serviced_on'],
                    'last_serviced_mileage' => $input['last_serviced_mileage'],
                ]);
            }

            $plan->save();
            $plan->load(['vehicle', 'typePlan']);
            $this->history->handle('service_plan', (string) $plan->ulid, 'updated', $old, $this->apply->planSnapshot($plan));

            return $plan;
        });
    }

    public function cancel(ServicePlan $plan, string $reason): ServicePlan
    {
        return DB::transaction(function () use ($plan, $reason): ServicePlan {
            $plan = ServicePlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $plan->load(['vehicle', 'typePlan']);

            if ($plan->isCancelled()) {
                throw new ConflictHttpException('This service plan is already cancelled.');
            }

            $old = $this->apply->planSnapshot($plan);
            $plan->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $this->history->handle('service_plan', (string) $plan->ulid, 'cancelled', $old, $this->apply->planSnapshot($plan), $reason);

            return $plan;
        });
    }

    public function refreshFromRecords(ServicePlan $plan): void
    {
        $latest = $plan->records()
            ->whereNull('cancelled_at')
            ->orderByDesc('serviced_on')
            ->orderByDesc('id')
            ->first();

        if ($latest !== null) {
            $plan->forceFill([
                'last_serviced_on' => $latest->serviced_on,
                'last_serviced_mileage' => $latest->mileage,
            ])->save();

            return;
        }

        $plan->forceFill([
            'last_serviced_on' => $plan->started_on,
            'last_serviced_mileage' => $plan->started_mileage,
        ])->save();
    }

    private function assertEditable(ServicePlan $plan): void
    {
        if ($plan->isCancelled()) {
            throw new ConflictHttpException('This service plan is cancelled.');
        }
    }

    private function assertVehicleOpen(Vehicle $vehicle): void
    {
        if ($vehicle->isCancelled()) {
            throw new ConflictHttpException('This vehicle is cancelled.');
        }
    }

    private function assertNameFree(int $vehicleId, string $name, ?int $ignoreId = null): void
    {
        $taken = ServicePlan::query()
            ->where('vehicle_id', $vehicleId)
            ->where('name', $name)
            ->whereNull('cancelled_at')
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'name' => ['This vehicle already has a service plan with that name.'],
            ]);
        }
    }

    private function assertMileage(Vehicle $vehicle, int $mileage): void
    {
        if ($mileage > $vehicle->current_mileage) {
            throw ValidationException::withMessages([
                'last_serviced_mileage' => ['The last service mileage cannot be higher than the vehicle current mileage.'],
            ]);
        }
    }
}

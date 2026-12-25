<?php

namespace App\Modules\Services\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Services\Models\ServiceTypePlan;
use App\Modules\Vehicles\Support\VehicleListItems;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveServiceTypePlan
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly VehicleListItems $listItems,
        private readonly ApplyTypeServicePlans $apply,
    ) {}

    /**
     * @param  array{vehicle_type: string, name: string, interval_km: int, interval_months: int}  $input
     */
    public function create(array $input): ServiceTypePlan
    {
        return DB::transaction(function () use ($input): ServiceTypePlan {
            $type = $this->listItems->requireActive($input['vehicle_type'], ListName::VehicleTypes, 'vehicle_type');
            $this->assertNameFree($type->id, $input['name']);

            $plan = ServiceTypePlan::query()->create([
                'vehicle_type_id' => $type->id,
                'name' => $input['name'],
                'interval_km' => $input['interval_km'],
                'interval_months' => $input['interval_months'],
            ]);
            $plan->load('vehicleType');
            $this->history->handle('service_type_plan', (string) $plan->ulid, 'created', null, $this->snapshot($plan));
            $this->apply->forTypePlan($plan);

            return $plan;
        });
    }

    /**
     * @param  array{vehicle_type: string, name: string, interval_km: int, interval_months: int}  $input
     */
    public function update(ServiceTypePlan $plan, array $input): ServiceTypePlan
    {
        return DB::transaction(function () use ($plan, $input): ServiceTypePlan {
            $plan = ServiceTypePlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $plan->load('vehicleType');
            $this->assertEditable($plan);

            $type = $this->listItems->requireActive($input['vehicle_type'], ListName::VehicleTypes, 'vehicle_type', $plan->vehicle_type_id);
            if ($type->id !== $plan->vehicle_type_id) {
                throw ValidationException::withMessages([
                    'vehicle_type' => ['A default plan stays on the vehicle type it was set for.'],
                ]);
            }
            $this->assertNameFree($type->id, $input['name'], $plan->id);

            $old = $this->snapshot($plan);
            $plan->fill([
                'name' => $input['name'],
                'interval_km' => $input['interval_km'],
                'interval_months' => $input['interval_months'],
            ])->save();
            $plan->load('vehicleType');
            $this->history->handle('service_type_plan', (string) $plan->ulid, 'updated', $old, $this->snapshot($plan));

            return $plan;
        });
    }

    public function cancel(ServiceTypePlan $plan, string $reason): ServiceTypePlan
    {
        return DB::transaction(function () use ($plan, $reason): ServiceTypePlan {
            $plan = ServiceTypePlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $plan->load('vehicleType');

            if ($plan->isCancelled()) {
                throw new ConflictHttpException('This default plan is already cancelled.');
            }

            $old = $this->snapshot($plan);
            $plan->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $this->history->handle('service_type_plan', (string) $plan->ulid, 'cancelled', $old, $this->snapshot($plan), $reason);

            return $plan;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(ServiceTypePlan $plan): array
    {
        return [
            'vehicle_type' => $plan->vehicleType->ulid,
            'name' => $plan->name,
            'interval_km' => $plan->interval_km,
            'interval_months' => $plan->interval_months,
            'cancelled' => $plan->isCancelled(),
        ];
    }

    private function assertEditable(ServiceTypePlan $plan): void
    {
        if ($plan->isCancelled()) {
            throw new ConflictHttpException('This default plan is cancelled.');
        }
    }

    private function assertNameFree(int $typeId, string $name, ?int $ignoreId = null): void
    {
        $taken = ServiceTypePlan::query()
            ->where('vehicle_type_id', $typeId)
            ->where('name', $name)
            ->whereNull('cancelled_at')
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'name' => ['This vehicle type already has a default plan with that name.'],
            ]);
        }
    }
}

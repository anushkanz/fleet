<?php

namespace App\Modules\Vehicles\Actions;

use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Services\Actions\ApplyTypeServicePlans;
use App\Modules\Vehicles\Enums\VehicleStatus;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Support\RegistrationNumber;
use App\Modules\Vehicles\Support\VehicleListItems;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateVehicle
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly VehicleListItems $listItems,
        private readonly ApplyTypeServicePlans $typePlans,
    ) {}

    /**
     * @param  array{registration_number: string, vehicle_type: string, vehicle_group: string, fuel_type: string, ownership: string, status?: string, tank_size: int, current_mileage: int, weekly_quota_litres?: mixed}  $input
     */
    public function handle(array $input): Vehicle
    {
        return DB::transaction(function () use ($input): Vehicle {
            $registration = RegistrationNumber::display($input['registration_number']);
            $key = RegistrationNumber::key($registration);
            $this->assertRegistration($key);

            $type = $this->listItems->requireActive($input['vehicle_type'], ListName::VehicleTypes, 'vehicle_type');
            $group = $this->listItems->requireActive($input['vehicle_group'], ListName::VehicleGroups, 'vehicle_group');
            $fuel = $this->listItems->requireActive($input['fuel_type'], ListName::FuelTypes, 'fuel_type');

            $vehicle = Vehicle::query()->create([
                'registration_number' => $registration,
                'registration_key' => $key,
                'vehicle_type_id' => $type->id,
                'vehicle_group_id' => $group->id,
                'fuel_type_id' => $fuel->id,
                'ownership' => $input['ownership'],
                'status' => VehicleStatus::from($input['status'] ?? VehicleStatus::Available->value),
                'tank_size' => $input['tank_size'],
                'current_mileage' => $input['current_mileage'],
                'weekly_quota_hundredths' => $this->quotaHundredths($input['weekly_quota_litres'] ?? null),
            ]);

            $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);
            $this->history->handle('vehicle', (string) $vehicle->ulid, 'created', null, $this->snapshot($vehicle));
            $this->typePlans->forVehicle($vehicle);

            return $vehicle;
        });
    }

    private function assertRegistration(string $key): void
    {
        if ($key === '') {
            throw ValidationException::withMessages([
                'registration_number' => ['Enter a registration number.'],
            ]);
        }

        if (Vehicle::query()->where('registration_key', $key)->exists()) {
            throw ValidationException::withMessages([
                'registration_number' => ['This registration number is already used.'],
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function snapshot(Vehicle $vehicle): array
    {
        return [
            'registration_number' => $vehicle->registration_number,
            'vehicle_type' => $vehicle->vehicleType->ulid,
            'vehicle_group' => $vehicle->vehicleGroup->ulid,
            'fuel_type' => $vehicle->fuelType->ulid,
            'ownership' => $vehicle->ownership,
            'status' => $vehicle->status->value,
            'tank_size' => $vehicle->tank_size,
            'current_mileage' => $vehicle->current_mileage,
            'weekly_quota_litres' => $vehicle->weekly_quota_hundredths === null ? null : FuelLitres::format($vehicle->weekly_quota_hundredths),
            'cancelled' => $vehicle->isCancelled(),
        ];
    }

    private function quotaHundredths(mixed $litres): ?int
    {
        if ($litres === null || $litres === '') {
            return null;
        }

        return FuelLitres::hundredths($litres);
    }
}

<?php

namespace App\Modules\Vehicles\Actions;

use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Vehicles\Enums\VehicleStatus;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Support\RegistrationNumber;
use App\Modules\Vehicles\Support\VehicleListItems;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UpdateVehicle
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly VehicleListItems $listItems,
        private readonly CreateVehicle $createVehicle,
    ) {}

    /**
     * @param  array{registration_number: string, vehicle_type: string, vehicle_group: string, fuel_type: string, ownership: string, status: string, tank_size: int, current_mileage: int, weekly_quota_litres?: mixed}  $input
     */
    public function handle(Vehicle $vehicle, array $input): Vehicle
    {
        return DB::transaction(function () use ($vehicle, $input): Vehicle {
            $vehicle = Vehicle::query()->whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);

            if ($vehicle->isCancelled()) {
                throw new ConflictHttpException('This vehicle is cancelled.');
            }

            $old = $this->createVehicle->snapshot($vehicle);

            $registration = RegistrationNumber::display($input['registration_number']);
            $key = RegistrationNumber::key($registration);
            $this->assertRegistration($vehicle, $key);

            $type = $this->listItems->requireActive($input['vehicle_type'], ListName::VehicleTypes, 'vehicle_type', $vehicle->vehicle_type_id);
            $group = $this->listItems->requireActive($input['vehicle_group'], ListName::VehicleGroups, 'vehicle_group', $vehicle->vehicle_group_id);
            $fuel = $this->listItems->requireActive($input['fuel_type'], ListName::FuelTypes, 'fuel_type', $vehicle->fuel_type_id);

            $vehicle->fill([
                'registration_number' => $registration,
                'registration_key' => $key,
                'vehicle_type_id' => $type->id,
                'vehicle_group_id' => $group->id,
                'fuel_type_id' => $fuel->id,
                'ownership' => $input['ownership'],
                'status' => VehicleStatus::from($input['status']),
                'tank_size' => $input['tank_size'],
                'current_mileage' => $input['current_mileage'],
                'weekly_quota_hundredths' => array_key_exists('weekly_quota_litres', $input)
                    ? $this->quotaHundredths($input['weekly_quota_litres'])
                    : $vehicle->weekly_quota_hundredths,
            ])->save();

            $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);
            $this->history->handle('vehicle', (string) $vehicle->ulid, 'updated', $old, $this->createVehicle->snapshot($vehicle));

            return $vehicle;
        });
    }

    private function assertRegistration(Vehicle $vehicle, string $key): void
    {
        if ($key === '') {
            throw ValidationException::withMessages([
                'registration_number' => ['Enter a registration number.'],
            ]);
        }

        $taken = Vehicle::query()
            ->where('registration_key', $key)
            ->whereKeyNot($vehicle->id)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'registration_number' => ['This registration number is already used.'],
            ]);
        }
    }

    private function quotaHundredths(mixed $litres): ?int
    {
        if ($litres === null || $litres === '') {
            return null;
        }

        return FuelLitres::hundredths($litres);
    }
}

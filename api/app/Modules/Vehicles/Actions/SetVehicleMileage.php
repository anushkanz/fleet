<?php

namespace App\Modules\Vehicles\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Vehicles\Models\Vehicle;

class SetVehicleMileage
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly CreateVehicle $createVehicle,
    ) {}

    public function handle(Vehicle $vehicle, int $mileage): Vehicle
    {
        $vehicle = Vehicle::query()->whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
        $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);

        if ($vehicle->current_mileage === $mileage) {
            return $vehicle;
        }

        $old = $this->createVehicle->snapshot($vehicle);
        $vehicle->forceFill(['current_mileage' => $mileage])->save();
        $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);
        $this->history->handle('vehicle', (string) $vehicle->ulid, 'updated', $old, $this->createVehicle->snapshot($vehicle));

        return $vehicle;
    }
}

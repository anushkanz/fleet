<?php

namespace App\Modules\Vehicles\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CancelVehicle
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly CreateVehicle $createVehicle,
    ) {}

    public function handle(Vehicle $vehicle, string $reason): Vehicle
    {
        return DB::transaction(function () use ($vehicle, $reason): Vehicle {
            $vehicle = Vehicle::query()->whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);

            if ($vehicle->isCancelled()) {
                throw new ConflictHttpException('This vehicle is already cancelled.');
            }

            $old = $this->createVehicle->snapshot($vehicle);
            $vehicle->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);
            $this->history->handle(
                'vehicle',
                (string) $vehicle->ulid,
                'cancelled',
                $old,
                $this->createVehicle->snapshot($vehicle),
                $reason,
            );

            return $vehicle;
        });
    }
}

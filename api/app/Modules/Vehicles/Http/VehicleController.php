<?php

namespace App\Modules\Vehicles\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\Services\Support\ServiceStatus;
use App\Modules\Vehicles\Actions\CancelVehicle;
use App\Modules\Vehicles\Actions\CreateVehicle;
use App\Modules\Vehicles\Actions\UpdateVehicle;
use App\Modules\Vehicles\Enums\VehicleStatus;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($this->canRead($request), 403);

        $vehicles = Vehicle::query()
            ->with(['vehicleType', 'vehicleGroup', 'fuelType', 'servicePlans'])
            ->orderBy('registration_number')
            ->get();

        return response()->json([
            'vehicles' => $vehicles->map(fn (Vehicle $vehicle): array => $this->payload($vehicle))->values(),
        ]);
    }

    public function show(Request $request, Vehicle $vehicle): JsonResponse
    {
        abort_unless($this->canRead($request), 403);

        $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType', 'servicePlans']);

        return response()->json(['vehicle' => $this->payload($vehicle)]);
    }

    public function store(Request $request, CreateVehicle $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::VehiclesManage->value), 403);

        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:255'],
            'vehicle_type' => ['required', 'string'],
            'vehicle_group' => ['required', 'string'],
            'fuel_type' => ['required', 'string'],
            'ownership' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', Rule::enum(VehicleStatus::class)],
            'tank_size' => ['required', 'integer', 'min:1'],
            'current_mileage' => ['required', 'integer', 'min:0'],
            'weekly_quota_litres' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);

        return response()->json(['vehicle' => $this->payload($action->handle($validated))], 201);
    }

    public function update(Request $request, Vehicle $vehicle, UpdateVehicle $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::VehiclesManage->value), 403);

        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:255'],
            'vehicle_type' => ['required', 'string'],
            'vehicle_group' => ['required', 'string'],
            'fuel_type' => ['required', 'string'],
            'ownership' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(VehicleStatus::class)],
            'tank_size' => ['required', 'integer', 'min:1'],
            'current_mileage' => ['required', 'integer', 'min:0'],
            'weekly_quota_litres' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);

        return response()->json(['vehicle' => $this->payload($action->handle($vehicle, $validated))]);
    }

    public function cancel(Request $request, Vehicle $vehicle, CancelVehicle $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::VehiclesManage->value), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['vehicle' => $this->payload($action->handle($vehicle, $validated['reason']))]);
    }

    private function canRead(Request $request): bool
    {
        $user = $request->user();
        if ($user === null) {
            return false;
        }

        return $user->can(StaffPermission::VehiclesManage->value)
            || $user->can(StaffPermission::TripsManage->value)
            || $user->can(StaffPermission::TripsEnter->value);
    }

    /** @return array<string, mixed> */
    private function payload(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->ulid,
            'registration_number' => $vehicle->registration_number,
            'vehicle_type' => [
                'id' => $vehicle->vehicleType->ulid,
                'name' => $vehicle->vehicleType->name,
            ],
            'vehicle_group' => [
                'id' => $vehicle->vehicleGroup->ulid,
                'name' => $vehicle->vehicleGroup->name,
            ],
            'fuel_type' => [
                'id' => $vehicle->fuelType->ulid,
                'name' => $vehicle->fuelType->name,
            ],
            'ownership' => $vehicle->ownership,
            'status' => $vehicle->status->value,
            'tank_size' => $vehicle->tank_size,
            'current_mileage' => $vehicle->current_mileage,
            'weekly_quota_litres' => $vehicle->weekly_quota_hundredths === null ? null : FuelLitres::format($vehicle->weekly_quota_hundredths),
            'cancelled' => $vehicle->isCancelled(),
            'cancellation_reason' => $vehicle->cancellation_reason,
            'service_status' => ServiceStatus::forVehicle($vehicle)['status'],
            'service_blocked' => ServiceStatus::blocks($vehicle),
        ];
    }
}

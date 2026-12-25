<?php

namespace App\Modules\Parts\Http;

use App\Modules\Parts\Actions\SaveVehiclePart;
use App\Modules\Parts\Enums\PartKind;
use App\Modules\Parts\Models\VehiclePart;
use App\Modules\Parts\Support\PartAccess;
use App\Modules\Parts\Support\PartLife;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class VehiclePartController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(PartAccess::canEnter($request->user()), 403);

        $parts = VehiclePart::query()
            ->with(['vehicle', 'replacedBy'])
            ->orderByDesc('fitted_on')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'vehicle_parts' => $parts->map(fn (VehiclePart $part): array => $this->payload($part))->values(),
        ]);
    }

    public function show(Request $request, VehiclePart $vehiclePart): JsonResponse
    {
        abort_unless(PartAccess::canEnter($request->user()), 403);
        $vehiclePart->load(['vehicle', 'replacedBy']);

        return response()->json(['vehicle_part' => $this->payload($vehiclePart)]);
    }

    public function store(Request $request, SaveVehiclePart $action): JsonResponse
    {
        abort_unless(PartAccess::canEnter($request->user()), 403);

        return response()->json(['vehicle_part' => $this->payload($action->create($this->validated($request)))], 201);
    }

    public function update(Request $request, VehiclePart $vehiclePart, SaveVehiclePart $action): JsonResponse
    {
        abort_unless(PartAccess::canEnter($request->user()), 403);

        return response()->json(['vehicle_part' => $this->payload($action->update($vehiclePart, $this->validated($request)))]);
    }

    public function replace(Request $request, VehiclePart $vehiclePart, SaveVehiclePart $action): JsonResponse
    {
        abort_unless(PartAccess::canEnter($request->user()), 403);

        return response()->json(['vehicle_part' => $this->payload($action->replace($vehiclePart, $this->validatedReplacement($request)))], 201);
    }

    public function cancel(Request $request, VehiclePart $vehiclePart, SaveVehiclePart $action): JsonResponse
    {
        abort_unless(PartAccess::canEnter($request->user()), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['vehicle_part' => $this->payload($action->cancel($vehiclePart, $validated['reason']))]);
    }

    /**
     * @return array{vehicle: string, kind: string, fitted_on: string, fitted_mileage: int, position: string, life_km: int, life_months: int}
     */
    private function validated(Request $request): array
    {
        /** @var array{vehicle: string, kind: string, fitted_on: string, fitted_mileage: int, position: string, life_km: int, life_months: int} $validated */
        $validated = $request->validate([
            'vehicle' => ['required', 'string'],
            'kind' => ['required', 'string', Rule::enum(PartKind::class)],
            'fitted_on' => ['required', 'date_format:Y-m-d'],
            'fitted_mileage' => ['required', 'integer', 'min:0'],
            'position' => ['required', 'string', 'max:255'],
            'life_km' => ['required', 'integer', 'min:1'],
            'life_months' => ['required', 'integer', 'min:1'],
        ]);

        return $validated;
    }

    /**
     * @return array{fitted_on: string, fitted_mileage: int, position: string, life_km: int, life_months: int}
     */
    private function validatedReplacement(Request $request): array
    {
        /** @var array{fitted_on: string, fitted_mileage: int, position: string, life_km: int, life_months: int} $validated */
        $validated = $request->validate([
            'fitted_on' => ['required', 'date_format:Y-m-d'],
            'fitted_mileage' => ['required', 'integer', 'min:0'],
            'position' => ['required', 'string', 'max:255'],
            'life_km' => ['required', 'integer', 'min:1'],
            'life_months' => ['required', 'integer', 'min:1'],
        ]);

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(VehiclePart $part): array
    {
        $today = Carbon::now(config('app.business_timezone'))->toDateString();
        $life = PartLife::forPart(
            $part->fitted_on->toDateString(),
            $part->fitted_mileage,
            $part->life_months,
            $part->life_km,
            $today,
            $part->vehicle->current_mileage,
        );

        return [
            'id' => $part->ulid,
            'vehicle' => [
                'id' => $part->vehicle->ulid,
                'registration_number' => $part->vehicle->registration_number,
                'current_mileage' => $part->vehicle->current_mileage,
            ],
            'kind' => $part->kind->value,
            'fitted_on' => $part->fitted_on->toDateString(),
            'fitted_mileage' => $part->fitted_mileage,
            'position' => $part->position,
            'life_km' => $part->life_km,
            'life_months' => $part->life_months,
            'end_on' => $life['end_on'],
            'end_mileage' => $life['end_mileage'],
            'status' => $part->isCurrent() ? $life['status'] : 'ok',
            'replaced' => $part->isReplaced(),
            'replaced_by' => $part->replacedBy?->ulid,
            'cancelled' => $part->isCancelled(),
            'cancellation_reason' => $part->cancellation_reason,
        ];
    }
}

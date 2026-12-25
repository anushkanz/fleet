<?php

namespace App\Modules\Services\Http;

use App\Modules\Services\Actions\SaveServiceTypePlan;
use App\Modules\Services\Models\ServiceTypePlan;
use App\Modules\Services\Support\ServiceAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceTypePlanController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        $plans = ServiceTypePlan::query()
            ->with('vehicleType')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return response()->json([
            'service_type_plans' => $plans->map(fn (ServiceTypePlan $plan): array => $this->payload($plan))->values(),
        ]);
    }

    public function show(Request $request, ServiceTypePlan $serviceTypePlan): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);
        $serviceTypePlan->load('vehicleType');

        return response()->json(['service_type_plan' => $this->payload($serviceTypePlan)]);
    }

    public function store(Request $request, SaveServiceTypePlan $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        return response()->json(['service_type_plan' => $this->payload($action->create($this->validated($request)))], 201);
    }

    public function update(Request $request, ServiceTypePlan $serviceTypePlan, SaveServiceTypePlan $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        return response()->json(['service_type_plan' => $this->payload($action->update($serviceTypePlan, $this->validated($request)))]);
    }

    public function cancel(Request $request, ServiceTypePlan $serviceTypePlan, SaveServiceTypePlan $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['service_type_plan' => $this->payload($action->cancel($serviceTypePlan, $validated['reason']))]);
    }

    /**
     * @return array{vehicle_type: string, name: string, interval_km: int, interval_months: int}
     */
    private function validated(Request $request): array
    {
        /** @var array{vehicle_type: string, name: string, interval_km: int, interval_months: int} $validated */
        $validated = $request->validate([
            'vehicle_type' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'interval_km' => ['required', 'integer', 'min:1'],
            'interval_months' => ['required', 'integer', 'min:1'],
        ]);

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(ServiceTypePlan $plan): array
    {
        return [
            'id' => $plan->ulid,
            'vehicle_type' => [
                'id' => $plan->vehicleType->ulid,
                'name' => $plan->vehicleType->name,
            ],
            'name' => $plan->name,
            'interval_km' => $plan->interval_km,
            'interval_months' => $plan->interval_months,
            'cancelled' => $plan->isCancelled(),
            'cancellation_reason' => $plan->cancellation_reason,
        ];
    }
}

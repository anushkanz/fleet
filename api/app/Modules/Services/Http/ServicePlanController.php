<?php

namespace App\Modules\Services\Http;

use App\Modules\Services\Actions\SaveServicePlan;
use App\Modules\Services\Models\ServicePlan;
use App\Modules\Services\Support\ServiceAccess;
use App\Modules\Services\Support\ServiceDue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ServicePlanController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        $plans = ServicePlan::query()
            ->with(['vehicle', 'typePlan'])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return response()->json([
            'service_plans' => $plans->map(fn (ServicePlan $plan): array => $this->payload($plan))->values(),
        ]);
    }

    public function show(Request $request, ServicePlan $servicePlan): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);
        $servicePlan->load(['vehicle', 'typePlan']);

        return response()->json(['service_plan' => $this->payload($servicePlan)]);
    }

    public function store(Request $request, SaveServicePlan $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        return response()->json(['service_plan' => $this->payload($action->create($this->validated($request)))], 201);
    }

    public function update(Request $request, ServicePlan $servicePlan, SaveServicePlan $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        return response()->json(['service_plan' => $this->payload($action->update($servicePlan, $this->validated($request)))]);
    }

    public function cancel(Request $request, ServicePlan $servicePlan, SaveServicePlan $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['service_plan' => $this->payload($action->cancel($servicePlan, $validated['reason']))]);
    }

    /**
     * @return array{vehicle: string, name: string, interval_km: int, interval_months: int, last_serviced_on: string, last_serviced_mileage: int}
     */
    private function validated(Request $request): array
    {
        /** @var array{vehicle: string, name: string, interval_km: int, interval_months: int, last_serviced_on: string, last_serviced_mileage: int} $validated */
        $validated = $request->validate([
            'vehicle' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'interval_km' => ['required', 'integer', 'min:1'],
            'interval_months' => ['required', 'integer', 'min:1'],
            'last_serviced_on' => ['required', 'date_format:Y-m-d'],
            'last_serviced_mileage' => ['required', 'integer', 'min:0'],
        ]);

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(ServicePlan $plan): array
    {
        $today = Carbon::now(config('app.business_timezone'))->toDateString();
        $due = ServiceDue::forPlan(
            $plan->last_serviced_on->toDateString(),
            $plan->last_serviced_mileage,
            $plan->interval_months,
            $plan->interval_km,
            $today,
            $plan->vehicle->current_mileage,
        );

        return [
            'id' => $plan->ulid,
            'vehicle' => [
                'id' => $plan->vehicle->ulid,
                'registration_number' => $plan->vehicle->registration_number,
                'current_mileage' => $plan->vehicle->current_mileage,
            ],
            'type_plan' => $plan->typePlan === null ? null : [
                'id' => $plan->typePlan->ulid,
                'name' => $plan->typePlan->name,
            ],
            'name' => $plan->name,
            'interval_km' => $plan->interval_km,
            'interval_months' => $plan->interval_months,
            'started_on' => $plan->started_on->toDateString(),
            'started_mileage' => $plan->started_mileage,
            'last_serviced_on' => $plan->last_serviced_on->toDateString(),
            'last_serviced_mileage' => $plan->last_serviced_mileage,
            'due_on' => $due['due_on'],
            'due_mileage' => $due['due_mileage'],
            'status' => $plan->isCancelled() ? 'ok' : $due['status'],
            'blocked' => ! $plan->isCancelled() && $due['blocked'],
            'cancelled' => $plan->isCancelled(),
            'cancellation_reason' => $plan->cancellation_reason,
        ];
    }
}

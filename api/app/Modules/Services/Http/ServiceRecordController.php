<?php

namespace App\Modules\Services\Http;

use App\Modules\Services\Actions\SaveServiceRecord;
use App\Modules\Services\Models\ServiceRecord;
use App\Modules\Services\Support\ServiceAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceRecordController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        $records = ServiceRecord::query()
            ->with(['vehicle', 'plan'])
            ->orderByDesc('serviced_on')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'service_records' => $records->map(fn (ServiceRecord $record): array => $this->payload($record))->values(),
        ]);
    }

    public function show(Request $request, ServiceRecord $serviceRecord): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);
        $serviceRecord->load(['vehicle', 'plan']);

        return response()->json(['service_record' => $this->payload($serviceRecord)]);
    }

    public function store(Request $request, SaveServiceRecord $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        return response()->json(['service_record' => $this->payload($action->create($this->validated($request)))], 201);
    }

    public function update(Request $request, ServiceRecord $serviceRecord, SaveServiceRecord $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        return response()->json(['service_record' => $this->payload($action->update($serviceRecord, $this->validated($request)))]);
    }

    public function cancel(Request $request, ServiceRecord $serviceRecord, SaveServiceRecord $action): JsonResponse
    {
        abort_unless(ServiceAccess::canEnter($request->user()), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['service_record' => $this->payload($action->cancel($serviceRecord, $validated['reason']))]);
    }

    /**
     * @return array{plan: string, serviced_on: string, mileage: int, work_done: string}
     */
    private function validated(Request $request): array
    {
        /** @var array{plan: string, serviced_on: string, mileage: int, work_done: string} $validated */
        $validated = $request->validate([
            'plan' => ['required', 'string'],
            'serviced_on' => ['required', 'date_format:Y-m-d'],
            'mileage' => ['required', 'integer', 'min:0'],
            'work_done' => ['required', 'string', 'max:255'],
        ]);

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(ServiceRecord $record): array
    {
        return [
            'id' => $record->ulid,
            'vehicle' => [
                'id' => $record->vehicle->ulid,
                'registration_number' => $record->vehicle->registration_number,
            ],
            'plan' => [
                'id' => $record->plan->ulid,
                'name' => $record->plan->name,
            ],
            'serviced_on' => $record->serviced_on->toDateString(),
            'mileage' => $record->mileage,
            'work_done' => $record->work_done,
            'cancelled' => $record->isCancelled(),
            'cancellation_reason' => $record->cancellation_reason,
        ];
    }
}

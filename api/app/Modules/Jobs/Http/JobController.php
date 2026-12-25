<?php

namespace App\Modules\Jobs\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Jobs\Actions\SaveJob;
use App\Modules\Jobs\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($this->canRead($request), 403);

        $jobs = Job::query()->with(['vehicle', 'driver'])->orderBy('planned_start')->get();

        return response()->json([
            'jobs' => $jobs->map(fn (Job $job): array => $this->payload($job))->values(),
        ]);
    }

    public function show(Request $request, Job $job): JsonResponse
    {
        abort_unless($this->canRead($request), 403);

        $job->load(['vehicle', 'driver']);

        return response()->json(['job' => $this->payload($job)]);
    }

    public function store(Request $request, SaveJob $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::JobsManage->value), 403);

        return response()->json(['job' => $this->payload($action->create($this->validated($request)))], 201);
    }

    public function update(Request $request, Job $job, SaveJob $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::JobsManage->value), 403);

        return response()->json(['job' => $this->payload($action->update($job, $this->validated($request)))]);
    }

    public function cancel(Request $request, Job $job, SaveJob $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::JobsManage->value), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['job' => $this->payload($action->cancel($job, $validated['reason']))]);
    }

    /**
     * @return array{purpose: string, destination: string, planned_start: string, planned_end: string, vehicle: string, driver: string, confirm_warnings?: bool}
     */
    private function validated(Request $request): array
    {
        /** @var array{purpose: string, destination: string, planned_start: string, planned_end: string, vehicle: string, driver: string, confirm_warnings?: bool} $validated */
        $validated = $request->validate([
            'purpose' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'planned_start' => ['required', 'date'],
            'planned_end' => ['required', 'date'],
            'vehicle' => ['required', 'string'],
            'driver' => ['required', 'string'],
            'confirm_warnings' => ['sometimes', 'boolean'],
        ]);

        return $validated;
    }

    private function canRead(Request $request): bool
    {
        $user = $request->user();
        if ($user === null) {
            return false;
        }

        return $user->can(StaffPermission::JobsManage->value)
            || $user->can(StaffPermission::TripsManage->value)
            || $user->can(StaffPermission::TripsEnter->value);
    }

    /** @return array<string, mixed> */
    private function payload(Job $job): array
    {
        return [
            'id' => $job->ulid,
            'purpose' => $job->purpose,
            'destination' => $job->destination,
            'planned_start' => $job->planned_start->utc()->toIso8601String(),
            'planned_end' => $job->planned_end->utc()->toIso8601String(),
            'vehicle' => [
                'id' => $job->vehicle->ulid,
                'registration_number' => $job->vehicle->registration_number,
            ],
            'driver' => [
                'id' => $job->driver->ulid,
                'name' => $job->driver->name,
            ],
            'warnings_confirmed' => $job->warnings_confirmed,
            'cancelled' => $job->isCancelled(),
            'cancellation_reason' => $job->cancellation_reason,
        ];
    }
}

<?php

namespace App\Modules\Drivers\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Drivers\Actions\CancelDriver;
use App\Modules\Drivers\Actions\CreateDriver;
use App\Modules\Drivers\Actions\SetDriverWorking;
use App\Modules\Drivers\Actions\UpdateDriver;
use App\Modules\Drivers\Models\Driver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($this->canRead($request), 403);

        $drivers = Driver::query()->orderBy('name')->get();
        $personal = $request->user()?->can(StaffPermission::DriversManage->value) ?? false;

        return response()->json([
            'drivers' => $drivers->map(fn (Driver $driver): array => $this->payload($driver, $personal))->values(),
        ]);
    }

    public function show(Request $request, Driver $driver): JsonResponse
    {
        abort_unless($this->canRead($request), 403);

        $personal = $request->user()?->can(StaffPermission::DriversManage->value) ?? false;

        return response()->json(['driver' => $this->payload($driver, $personal)]);
    }

    public function store(Request $request, CreateDriver $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DriversManage->value), 403);

        return response()->json(['driver' => $this->payload($action->handle($this->validated($request)))], 201);
    }

    public function update(Request $request, Driver $driver, UpdateDriver $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DriversManage->value), 403);

        return response()->json(['driver' => $this->payload($action->handle($driver, $this->validated($request)))]);
    }

    public function cancel(Request $request, Driver $driver, CancelDriver $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DriversManage->value), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['driver' => $this->payload($action->handle($driver, $validated['reason']))]);
    }

    public function markNotWorking(Request $request, Driver $driver, SetDriverWorking $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DriversManage->value), 403);

        return response()->json(['driver' => $this->payload($action->handle($driver, true))]);
    }

    public function markWorking(Request $request, Driver $driver, SetDriverWorking $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DriversManage->value), 403);

        return response()->json(['driver' => $this->payload($action->handle($driver, false))]);
    }

    /** @return array{name: string, contact_details: string, licence_number: string, licence_classes: array<int|string, string>, licence_expiry: string} */
    private function validated(Request $request): array
    {
        /** @var array{name: string, contact_details: string, licence_number: string, licence_classes: array<int|string, string>, licence_expiry: string} $validated */
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_details' => ['required', 'string', 'max:255'],
            'licence_number' => ['required', 'string', 'max:255'],
            'licence_classes' => ['required', 'array', 'min:1'],
            'licence_classes.*' => ['required', 'string', 'max:255'],
            'licence_expiry' => ['required', 'date'],
        ]);

        return $validated;
    }

    private function canRead(Request $request): bool
    {
        $user = $request->user();
        if ($user === null) {
            return false;
        }

        return $user->can(StaffPermission::DriversManage->value)
            || $user->can(StaffPermission::TripsManage->value)
            || $user->can(StaffPermission::TripsEnter->value);
    }

    /** @return array<string, mixed> */
    private function payload(Driver $driver, bool $personal = true): array
    {
        $payload = [
            'id' => $driver->ulid,
            'name' => $driver->name,
            'cancelled' => $driver->isCancelled(),
            'cancellation_reason' => $driver->cancellation_reason,
            'not_working' => $driver->not_working,
        ];

        if (! $personal) {
            return $payload;
        }

        return [
            ...$payload,
            'contact_details' => $driver->contact_details,
            'licence_number' => $driver->licence_number,
            'licence_classes' => $driver->licence_classes,
            'licence_expiry' => $driver->licence_expiry->toDateString(),
        ];
    }
}

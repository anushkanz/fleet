<?php

namespace App\Modules\Drivers\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Drivers\Actions\CancelDriver;
use App\Modules\Drivers\Actions\CreateDriver;
use App\Modules\Drivers\Actions\UpdateDriver;
use App\Modules\Drivers\Models\Driver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DriversManage->value), 403);

        $drivers = Driver::query()->orderBy('name')->get();

        return response()->json([
            'drivers' => $drivers->map(fn (Driver $driver): array => $this->payload($driver))->values(),
        ]);
    }

    public function show(Request $request, Driver $driver): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DriversManage->value), 403);

        return response()->json(['driver' => $this->payload($driver)]);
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

    /** @return array<string, mixed> */
    private function payload(Driver $driver): array
    {
        return [
            'id' => $driver->ulid,
            'name' => $driver->name,
            'contact_details' => $driver->contact_details,
            'licence_number' => $driver->licence_number,
            'licence_classes' => $driver->licence_classes,
            'licence_expiry' => $driver->licence_expiry->toDateString(),
            'cancelled' => $driver->isCancelled(),
            'cancellation_reason' => $driver->cancellation_reason,
        ];
    }
}

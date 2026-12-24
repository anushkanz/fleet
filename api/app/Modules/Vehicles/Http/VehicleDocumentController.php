<?php

namespace App\Modules\Vehicles\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Vehicles\Actions\CreateVehicleDocument;
use App\Modules\Vehicles\Actions\RenewVehicleDocument;
use App\Modules\Vehicles\Enums\VehicleDocumentType;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use App\Modules\Vehicles\Support\DocumentExpiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleDocumentController
{
    public function index(Request $request, Vehicle $vehicle): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DocumentsManage->value), 403);

        $documents = $vehicle->documents()->with('file')->orderByDesc('id')->get();

        return response()->json([
            'documents' => $documents->map(fn (VehicleDocument $document): array => $this->payload($document))->values(),
        ]);
    }

    public function store(Request $request, Vehicle $vehicle, CreateVehicleDocument $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DocumentsManage->value), 403);

        $validated = $request->validate([
            'type' => ['required', Rule::enum(VehicleDocumentType::class)],
            'number' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date'],
            'expires_on' => ['required', 'date'],
            'file' => ['required', 'string'],
        ]);

        return response()->json(['document' => $this->payload($action->handle($vehicle, $validated))], 201);
    }

    public function renew(
        Request $request,
        Vehicle $vehicle,
        VehicleDocument $document,
        RenewVehicleDocument $action,
    ): JsonResponse {
        abort_unless($request->user()?->can(StaffPermission::DocumentsManage->value), 403);

        $validated = $request->validate([
            'number' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date'],
            'expires_on' => ['required', 'date'],
            'file' => ['required', 'string'],
        ]);

        return response()->json(['document' => $this->payload($action->handle($vehicle, $document, $validated))]);
    }

    /** @return array<string, mixed> */
    private function payload(VehicleDocument $document): array
    {
        return [
            'id' => $document->ulid,
            'type' => $document->type->value,
            'number' => $document->number,
            'starts_on' => $document->starts_on->toDateString(),
            'expires_on' => $document->expires_on->toDateString(),
            'file' => [
                'id' => $document->file->ulid,
                'original_name' => $document->file->original_name,
            ],
            'current' => $document->current,
            'cancelled' => $document->cancelled_at !== null,
            'cancellation_reason' => $document->cancellation_reason,
            'expiry_status' => DocumentExpiry::status($document->expires_on->toDateString()),
        ];
    }
}

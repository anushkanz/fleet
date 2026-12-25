<?php

namespace App\Modules\Incidents\Http;

use App\Models\User;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Incidents\Actions\SaveIncident;
use App\Modules\Incidents\Enums\FineIssuedBy;
use App\Modules\Incidents\Models\Incident;
use App\Modules\Incidents\Support\IncidentAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IncidentController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);

        $incidents = Incident::query()
            ->with($this->relations())
            ->when($request->filled('vehicle'), function ($query) use ($request): void {
                $query->whereHas('vehicle', fn ($vehicle) => $vehicle->where('ulid', $request->string('vehicle')));
            })
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'incidents' => $incidents->map(fn (Incident $incident): array => $this->payload($incident))->values(),
        ]);
    }

    public function show(Request $request, Incident $incident): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);
        $incident->load($this->relations());

        return response()->json(['incident' => $this->payload($incident)]);
    }

    public function store(Request $request, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);
        $user = $this->actor($request);

        return response()->json(['incident' => $this->payload($action->create($this->validated($request), $user))], 201);
    }

    public function update(Request $request, Incident $incident, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);
        $user = $this->actor($request);

        return response()->json(['incident' => $this->payload($action->update($incident, $this->validated($request), $user))]);
    }

    public function payFine(Request $request, Incident $incident, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);

        return response()->json(['incident' => $this->payload($action->payFine($incident, $this->actor($request), $this->reason($request)))]);
    }

    public function courtFine(Request $request, Incident $incident, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);

        return response()->json(['incident' => $this->payload($action->courtFine($incident, $this->actor($request), $this->reason($request)))]);
    }

    public function closeFine(Request $request, Incident $incident, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);

        $validated = $request->validate([
            'details' => ['required', 'string', 'max:255'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        return response()->json([
            'incident' => $this->payload($action->closeFine($incident, $validated['details'], $this->actor($request), $this->trim($validated['reason'] ?? null))),
        ]);
    }

    public function claimClaimed(Request $request, Incident $incident, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);

        return response()->json(['incident' => $this->payload($action->claimClaimed($incident, $this->actor($request), $this->reason($request)))]);
    }

    public function claimPaid(Request $request, Incident $incident, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);

        return response()->json(['incident' => $this->payload($action->claimPaid($incident, $this->actor($request), $this->reason($request)))]);
    }

    public function claimRefused(Request $request, Incident $incident, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);

        return response()->json(['incident' => $this->payload($action->claimRefused($incident, $this->actor($request), $this->reason($request)))]);
    }

    public function cancel(Request $request, Incident $incident, SaveIncident $action): JsonResponse
    {
        abort_unless(IncidentAccess::canEnter($request->user()), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['incident' => $this->payload($action->cancel($incident, $validated['reason'], $this->actor($request)))]);
    }

    /**
     * @return array{date: string, vehicle: string, driver: string, place: string, description: string, police_station: string, files?: list<string>, fine?: array{amount: int, issued_by: string, photo: string, supplier?: string|null, supplier_name?: string|null}|null, claim?: bool, reason?: string|null}
     */
    private function validated(Request $request): array
    {
        /** @var array{date: string, vehicle: string, driver: string, place: string, description: string, police_station: string, files?: list<string>, fine?: array{amount: int, issued_by: string, photo: string, supplier?: string|null, supplier_name?: string|null}|null, claim?: bool, reason?: string|null} $validated */
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'vehicle' => ['required', 'string'],
            'driver' => ['required', 'string'],
            'place' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'police_station' => ['required', 'string', 'max:255'],
            'files' => ['sometimes', 'array'],
            'files.*' => ['string'],
            'fine' => ['sometimes', 'nullable', 'array'],
            'fine.amount' => ['required_with:fine', 'integer', 'min:1'],
            'fine.issued_by' => ['required_with:fine', 'string', Rule::enum(FineIssuedBy::class)],
            'fine.photo' => ['required_with:fine', 'string'],
            'fine.supplier' => ['sometimes', 'nullable', 'string'],
            'fine.supplier_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'claim' => ['sometimes', 'boolean'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if (isset($validated['fine']['amount'])) {
            $validated['fine']['amount'] = (int) $validated['fine']['amount'];
        }
        $validated['claim'] = (bool) ($validated['claim'] ?? false);
        $validated['reason'] = $this->trim($validated['reason'] ?? null);

        return $validated;
    }

    private function reason(Request $request): ?string
    {
        $validated = $request->validate([
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        return $this->trim($validated['reason'] ?? null);
    }

    private function trim(mixed $value): ?string
    {
        $reason = trim((string) $value);

        return $reason === '' ? null : $reason;
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /** @return array<string, mixed> */
    private function payload(Incident $incident): array
    {
        return [
            'id' => $incident->ulid,
            'date' => $incident->incident_date->toDateString(),
            'vehicle' => [
                'id' => $incident->vehicle->ulid,
                'registration_number' => $incident->vehicle->registration_number,
            ],
            'driver' => [
                'id' => $incident->driver->ulid,
                'name' => $incident->driver->name,
            ],
            'place' => $incident->place,
            'description' => $incident->description,
            'police_station' => $incident->police_station,
            'files' => $incident->files->map(fn (StoredFile $file): array => [
                'id' => $file->ulid,
                'original_name' => $file->original_name,
            ])->values(),
            'fine' => $incident->fine === null ? null : [
                'amount' => $incident->fine->amount_cents,
                'issued_by' => $incident->fine->issued_by->value,
                'supplier' => [
                    'id' => $incident->fine->supplier->ulid,
                    'name' => $incident->fine->supplier->name,
                ],
                'photo' => [
                    'id' => $incident->fine->photo->ulid,
                    'original_name' => $incident->fine->photo->original_name,
                ],
                'status' => $incident->fine->status->value,
                'close_details' => $incident->fine->close_details,
                'expense' => $incident->fine->expense === null ? null : [
                    'id' => $incident->fine->expense->ulid,
                    'amount' => $incident->fine->expense->amount_cents,
                    'cancelled' => $incident->fine->expense->isCancelled(),
                ],
            ],
            'claim' => $incident->claim === null ? null : [
                'status' => $incident->claim->status->value,
            ],
            'cancelled' => $incident->isCancelled(),
            'cancellation_reason' => $incident->cancellation_reason,
        ];
    }

    /** @return list<string> */
    private function relations(): array
    {
        return ['vehicle', 'driver', 'files', 'fine.supplier', 'fine.photo', 'fine.expense', 'claim'];
    }
}

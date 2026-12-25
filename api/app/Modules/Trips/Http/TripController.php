<?php

namespace App\Modules\Trips\Http;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Trips\Actions\ReviewTrip;
use App\Modules\Trips\Actions\SaveTrip;
use App\Modules\Trips\Enums\MismatchReason;
use App\Modules\Trips\Enums\TripUse;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Support\PaperBookPdf;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TripController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeTrips($request);

        $trips = Trip::query()->with(['vehicle', 'driver', 'job', 'photo'])->orderBy('trip_date')->orderBy('id')->get();

        return response()->json([
            'trips' => $trips->map(fn (Trip $trip): array => $this->payload($trip))->values(),
        ]);
    }

    public function show(Request $request, Trip $trip): JsonResponse
    {
        $this->authorizeTrips($request);

        $trip->load(['vehicle', 'driver', 'job', 'photo']);

        return response()->json(['trip' => $this->payload($trip)]);
    }

    public function print(Request $request, PaperBookPdf $pdf): Response
    {
        $this->authorizeTrips($request);

        $validated = $request->validate([
            'vehicle' => ['required', 'string'],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $vehicle = Vehicle::query()->where('ulid', $validated['vehicle'])->first();
        abort_if($vehicle === null, 404);

        $trips = Trip::query()
            ->with(['driver', 'job'])
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('trip_date', '>=', $validated['from'])
            ->whereDate('trip_date', '<=', $validated['to'])
            ->orderBy('trip_date')
            ->orderBy('id')
            ->get();

        $fills = FuelRecord::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('fuel_date', '>=', $validated['from'])
            ->whereDate('fuel_date', '<=', $validated['to'])
            ->orderBy('fuel_date')
            ->orderBy('id')
            ->get();

        $safeRegistration = preg_replace('/[^A-Za-z0-9._-]+/', '-', $vehicle->registration_number) ?? 'vehicle';
        $filename = 'paper-book-'.$safeRegistration.'-'.$validated['from'].'-'.$validated['to'].'.pdf';

        return response($pdf->render($vehicle, $validated['from'], $validated['to'], $trips, $fills), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function store(Request $request, SaveTrip $action): JsonResponse
    {
        $this->authorizeTrips($request);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        [$trip, $created] = $action->create($this->validated($request), $user, $this->idempotencyKey($request));

        if (! $created) {
            return response()->json(['trip' => $this->payload($trip)]);
        }

        return response()->json(['trip' => $this->payload($trip)], 201);
    }

    public function update(Request $request, Trip $trip, SaveTrip $action): JsonResponse
    {
        $this->authorizeTrips($request);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json(['trip' => $this->payload($action->update($trip, $this->validated($request), $user))]);
    }

    public function cancel(Request $request, Trip $trip, SaveTrip $action): JsonResponse
    {
        $this->authorizeTrips($request);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['trip' => $this->payload($action->cancel($trip, $validated['reason'], $user))]);
    }

    public function review(Request $request, Trip $trip, ReviewTrip $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::TripsManage->value), 403);

        return response()->json(['trip' => $this->payload($action->handle($trip))]);
    }

    private function authorizeTrips(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user?->can(StaffPermission::TripsManage->value) || $user?->can(StaffPermission::TripsEnter->value),
            403,
        );
    }

    private function idempotencyKey(Request $request): string
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || trim($key) === '' || strlen($key) > 255) {
            throw ValidationException::withMessages([
                'Idempotency-Key' => ['Send an Idempotency-Key header so a retry is not stored twice.'],
            ]);
        }

        return $key;
    }

    /**
     * @return array{date: string, vehicle: string, driver: string, start_mileage: int, end_mileage: int, details: string, use: string, job?: string|null, mismatch_reason?: string|null, photo?: string|null, reason?: string|null}
     */
    private function validated(Request $request): array
    {
        /** @var array{date: string, vehicle: string, driver: string, start_mileage: int, end_mileage: int, details: string, use: string, job?: string|null, mismatch_reason?: string|null, photo?: string|null, reason?: string|null} $validated */
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'vehicle' => ['required', 'string'],
            'driver' => ['required', 'string'],
            'start_mileage' => ['required', 'integer', 'min:0'],
            'end_mileage' => ['required', 'integer', 'min:0'],
            'details' => ['required', 'string', 'max:255'],
            'use' => ['required', Rule::enum(TripUse::class)],
            'job' => ['sometimes', 'nullable', 'string'],
            'mismatch_reason' => ['sometimes', 'nullable', Rule::enum(MismatchReason::class)],
            'photo' => ['sometimes', 'nullable', 'string'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $validated['start_mileage'] = (int) $validated['start_mileage'];
        $validated['end_mileage'] = (int) $validated['end_mileage'];

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(Trip $trip): array
    {
        return [
            'id' => $trip->ulid,
            'date' => $trip->trip_date->toDateString(),
            'vehicle' => [
                'id' => $trip->vehicle->ulid,
                'registration_number' => $trip->vehicle->registration_number,
            ],
            'driver' => [
                'id' => $trip->driver->ulid,
                'name' => $trip->driver->name,
            ],
            'start_mileage' => $trip->start_mileage,
            'end_mileage' => $trip->end_mileage,
            'details' => $trip->details,
            'use' => $trip->use->value,
            'job' => $trip->job === null ? null : [
                'id' => $trip->job->ulid,
                'purpose' => $trip->job->purpose,
            ],
            'mismatch_reason' => $trip->mismatch_reason?->value,
            'photo' => $trip->photo === null ? null : [
                'id' => $trip->photo->ulid,
                'original_name' => $trip->photo->original_name,
            ],
            'reviewed' => $trip->isReviewed(),
            'needs_review' => ! $trip->isCancelled() && ! $trip->isReviewed(),
            'cancelled' => $trip->isCancelled(),
            'cancellation_reason' => $trip->cancellation_reason,
        ];
    }
}

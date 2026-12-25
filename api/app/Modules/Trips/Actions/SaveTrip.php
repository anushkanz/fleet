<?php

namespace App\Modules\Trips\Actions;

use App\Models\User;
use App\Modules\Drivers\Models\Driver;
use App\Modules\Files\Models\StoredFile;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Jobs\Models\Job;
use App\Modules\Months\Support\MonthLock;
use App\Modules\Trips\Enums\MismatchReason;
use App\Modules\Trips\Enums\TripUse;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripIdempotencyKey;
use App\Modules\Vehicles\Actions\SetVehicleMileage;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveTrip
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly SetVehicleMileage $setVehicleMileage,
        private readonly MonthLock $months,
    ) {}

    /**
     * @param  array{date: string, vehicle: string, driver: string, start_mileage: int, end_mileage: int, details: string, use: string, job?: string|null, mismatch_reason?: string|null, photo?: string|null, reason?: string|null}  $input
     * @return array{0: Trip, 1: bool}
     */
    public function create(array $input, User $user, string $idempotencyKey): array
    {
        return DB::transaction(function () use ($input, $user, $idempotencyKey): array {
            $hash = $this->requestHash($input);
            $existing = TripIdempotencyKey::query()
                ->where('user_id', $user->id)
                ->where('key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing instanceof TripIdempotencyKey) {
                return [$this->replay($existing, $hash), false];
            }

            $lock = $this->months->guard($user, [$input['date']], $input['reason'] ?? null);
            [$vehicle, $driver, $job, $photo] = $this->resolve($input);
            $this->lockVehicles([$vehicle]);
            $vehicle = Vehicle::query()->whereKey($vehicle->id)->firstOrFail();

            $trip = $this->write(new Trip, $input, $vehicle, $driver, $job, $photo);
            $this->assertFirstStart($vehicle, $trip);
            $this->assertChain($vehicle);
            $this->syncMileage($vehicle);
            $trip->load(['vehicle', 'driver', 'job', 'photo']);
            $this->history->handle('trip', (string) $trip->ulid, 'created', null, $this->snapshot($trip), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'trip', (string) $trip->ulid, 'created', $lock['reason']);

            try {
                TripIdempotencyKey::query()->create([
                    'user_id' => $user->id,
                    'key' => $idempotencyKey,
                    'request_hash' => $hash,
                    'trip_id' => $trip->id,
                ]);
            } catch (QueryException $exception) {
                $existing = TripIdempotencyKey::query()
                    ->where('user_id', $user->id)
                    ->where('key', $idempotencyKey)
                    ->first();

                if ($existing instanceof TripIdempotencyKey) {
                    throw new ConflictHttpException('This save is already being stored. Retry with the same Idempotency-Key.');
                }

                throw $exception;
            }

            return [$trip, true];
        });
    }

    /**
     * @param  array{date: string, vehicle: string, driver: string, start_mileage: int, end_mileage: int, details: string, use: string, job?: string|null, mismatch_reason?: string|null, photo?: string|null, reason?: string|null}  $input
     */
    public function update(Trip $trip, array $input, User $user): Trip
    {
        return DB::transaction(function () use ($trip, $input, $user): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            $trip->load(['vehicle', 'driver', 'job', 'photo']);

            if ($trip->isCancelled()) {
                throw new ConflictHttpException('This trip is cancelled.');
            }

            if ($trip->isReviewed() && ! $user->can('trips.manage')) {
                throw new ConflictHttpException('This trip is reviewed.');
            }

            $lock = $this->months->guard($user, [$trip->trip_date->toDateString(), $input['date']], $input['reason'] ?? null);
            $previousVehicle = $trip->vehicle;
            [$vehicle, $driver, $job, $photo] = $this->resolve($input);
            $this->lockVehicles([$previousVehicle, $vehicle]);

            $old = $this->snapshot($trip);
            $trip = $this->write($trip, $input, $vehicle, $driver, $job, $photo);
            $this->assertChain($previousVehicle);
            if ($previousVehicle->id !== $vehicle->id) {
                $this->assertChain($vehicle);
                $this->syncMileage($previousVehicle);
            }
            $this->syncMileage($vehicle);
            $trip->load(['vehicle', 'driver', 'job', 'photo']);
            $this->history->handle('trip', (string) $trip->ulid, 'updated', $old, $this->snapshot($trip), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'trip', (string) $trip->ulid, 'updated', $lock['reason']);

            return $trip;
        });
    }

    public function cancel(Trip $trip, string $reason, User $user): Trip
    {
        return DB::transaction(function () use ($trip, $reason, $user): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            $trip->load(['vehicle', 'driver', 'job', 'photo']);

            if ($trip->isCancelled()) {
                throw new ConflictHttpException('This trip is already cancelled.');
            }

            if ($trip->isReviewed() && ! $user->can('trips.manage')) {
                throw new ConflictHttpException('This trip is reviewed.');
            }

            $lock = $this->months->guard($user, [$trip->trip_date->toDateString()], $reason);
            $vehicle = $trip->vehicle;
            $this->lockVehicles([$vehicle]);

            $old = $this->snapshot($trip);
            $trip->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $this->assertChain($vehicle);
            $this->syncMileage($vehicle);
            $trip->load(['vehicle', 'driver', 'job', 'photo']);
            $this->history->handle('trip', (string) $trip->ulid, 'cancelled', $old, $this->snapshot($trip), $reason);
            $this->months->listChange($user, $lock['months'], 'trip', (string) $trip->ulid, 'cancelled', $lock['reason']);

            return $trip;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(Trip $trip): array
    {
        return [
            'date' => $trip->trip_date->toDateString(),
            'vehicle' => $trip->vehicle->ulid,
            'driver' => $trip->driver->ulid,
            'start_mileage' => $trip->start_mileage,
            'end_mileage' => $trip->end_mileage,
            'details' => $trip->details,
            'use' => $trip->use->value,
            'job' => $trip->job?->ulid,
            'mismatch_reason' => $trip->mismatch_reason?->value,
            'photo' => $trip->photo?->ulid,
            'reviewed' => $trip->isReviewed(),
            'cancelled' => $trip->isCancelled(),
        ];
    }

    /**
     * @param  array{date: string, vehicle: string, driver: string, start_mileage: int, end_mileage: int, details: string, use: string, job?: string|null, mismatch_reason?: string|null, photo?: string|null}  $input
     */
    private function requestHash(array $input): string
    {
        $payload = [
            'date' => $input['date'],
            'vehicle' => $input['vehicle'],
            'driver' => $input['driver'],
            'start_mileage' => $input['start_mileage'],
            'end_mileage' => $input['end_mileage'],
            'details' => $input['details'],
            'use' => $input['use'],
            'job' => $input['job'] ?? null,
            'mismatch_reason' => $input['mismatch_reason'] ?? null,
            'photo' => $input['photo'] ?? null,
        ];

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function replay(TripIdempotencyKey $existing, string $hash): Trip
    {
        if ($existing->request_hash !== $hash) {
            throw new ConflictHttpException('This Idempotency-Key was already used with a different trip.');
        }

        $trip = $existing->trip()->with(['vehicle', 'driver', 'job', 'photo'])->firstOrFail();

        return $trip;
    }

    /**
     * @param  array{date: string, vehicle: string, driver: string, start_mileage: int, end_mileage: int, details: string, use: string, job?: string|null, mismatch_reason?: string|null, photo?: string|null}  $input
     * @return array{0: Vehicle, 1: Driver, 2: Job|null, 3: StoredFile|null}
     */
    private function resolve(array $input): array
    {
        if ($input['end_mileage'] < $input['start_mileage']) {
            throw ValidationException::withMessages([
                'end_mileage' => ['End mileage cannot be lower than start mileage.'],
            ]);
        }

        $vehicle = Vehicle::query()->where('ulid', $input['vehicle'])->first();
        $driver = Driver::query()->where('ulid', $input['driver'])->first();

        if (! $vehicle instanceof Vehicle) {
            throw ValidationException::withMessages(['vehicle' => ['Choose a vehicle that exists.']]);
        }

        if (! $driver instanceof Driver) {
            throw ValidationException::withMessages(['driver' => ['Choose a driver that exists.']]);
        }

        $job = null;
        if (($input['job'] ?? null) !== null && $input['job'] !== '') {
            $job = Job::query()->where('ulid', $input['job'])->first();
            if (! $job instanceof Job) {
                throw ValidationException::withMessages(['job' => ['Choose a job that exists.']]);
            }
        }

        $photo = null;
        if (($input['photo'] ?? null) !== null && $input['photo'] !== '') {
            $photo = StoredFile::query()->where('ulid', $input['photo'])->first();
            if (! $photo instanceof StoredFile) {
                throw ValidationException::withMessages(['photo' => ['Choose a photo that was uploaded.']]);
            }
        }

        return [$vehicle, $driver, $job, $photo];
    }

    /** @param  list<Vehicle>  $vehicles */
    private function lockVehicles(array $vehicles): void
    {
        $ids = collect($vehicles)->map(fn (Vehicle $vehicle): int => $vehicle->id)->unique()->sort()->values();

        foreach ($ids as $id) {
            Vehicle::query()->whereKey($id)->lockForUpdate()->firstOrFail();
        }
    }

    /**
     * @param  array{date: string, vehicle: string, driver: string, start_mileage: int, end_mileage: int, details: string, use: string, job?: string|null, mismatch_reason?: string|null, photo?: string|null}  $input
     */
    private function write(Trip $trip, array $input, Vehicle $vehicle, Driver $driver, ?Job $job, ?StoredFile $photo): Trip
    {
        $trip->fill([
            'trip_date' => $input['date'],
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'start_mileage' => $input['start_mileage'],
            'end_mileage' => $input['end_mileage'],
            'details' => $input['details'],
            'use' => TripUse::from($input['use']),
            'job_id' => $job?->id,
            'mismatch_reason' => isset($input['mismatch_reason'])
                ? MismatchReason::from($input['mismatch_reason'])
                : null,
        ]);

        if (! $trip->exists || array_key_exists('photo', $input)) {
            $trip->photo_id = $photo?->id;
        }

        $trip->save();

        return $trip;
    }

    private function assertFirstStart(Vehicle $vehicle, Trip $trip): void
    {
        $hasEarlier = Trip::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('cancelled_at')
            ->whereKeyNot($trip->id)
            ->exists();

        if ($hasEarlier) {
            return;
        }

        if ($trip->start_mileage !== $vehicle->current_mileage && $trip->mismatch_reason === null) {
            throw ValidationException::withMessages([
                'start_mileage' => ['Start mileage must equal the vehicle current mileage, or give a mismatch reason.'],
            ]);
        }
    }

    private function assertChain(Vehicle $vehicle): void
    {
        /** @var Collection<int, Trip> $trips */
        $trips = Trip::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('cancelled_at')
            ->orderBy('trip_date')
            ->orderBy('id')
            ->get();

        $previous = null;

        foreach ($trips as $trip) {
            if ($previous instanceof Trip
                && $trip->start_mileage !== $previous->end_mileage
                && $trip->mismatch_reason === null) {
                throw ValidationException::withMessages([
                    'start_mileage' => ['Start mileage must equal the last end mileage, or give a mismatch reason.'],
                ]);
            }

            $previous = $trip;
        }
    }

    private function syncMileage(Vehicle $vehicle): void
    {
        $latest = Trip::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('cancelled_at')
            ->orderByDesc('trip_date')
            ->orderByDesc('id')
            ->first();

        if ($latest instanceof Trip) {
            $this->setVehicleMileage->handle($vehicle, $latest->end_mileage);
        }
    }
}

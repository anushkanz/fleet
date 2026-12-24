<?php

namespace App\Modules\Jobs\Actions;

use App\Modules\Drivers\Models\Driver;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Jobs\Models\Job;
use App\Modules\Jobs\Support\AssignmentCheck;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveJob
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly AssignmentCheck $assignmentCheck,
    ) {}

    /**
     * @param  array{purpose: string, destination: string, planned_start: string, planned_end: string, vehicle: string, driver: string, confirm_warnings?: bool}  $input
     */
    public function create(array $input): Job
    {
        return DB::transaction(function () use ($input): Job {
            [$vehicle, $driver, $start, $end] = $this->resolve($input);
            $this->assignmentCheck->assertAssignable(
                $vehicle,
                $driver,
                $start,
                $end,
                (bool) ($input['confirm_warnings'] ?? false),
            );

            $job = $this->write(new Job, $input, $vehicle, $driver, $start, $end);
            $job->load(['vehicle', 'driver']);
            $this->history->handle('job', (string) $job->ulid, 'created', null, $this->snapshot($job));

            return $job;
        });
    }

    /**
     * @param  array{purpose: string, destination: string, planned_start: string, planned_end: string, vehicle: string, driver: string, confirm_warnings?: bool}  $input
     */
    public function update(Job $job, array $input): Job
    {
        return DB::transaction(function () use ($job, $input): Job {
            $job = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();
            $job->load(['vehicle', 'driver']);

            if ($job->isCancelled()) {
                throw new ConflictHttpException('This job is cancelled.');
            }

            [$vehicle, $driver, $start, $end] = $this->resolve($input);
            $this->assignmentCheck->assertAssignable(
                $vehicle,
                $driver,
                $start,
                $end,
                (bool) ($input['confirm_warnings'] ?? false),
                $job,
            );

            $old = $this->snapshot($job);
            $job = $this->write($job, $input, $vehicle, $driver, $start, $end);
            $job->load(['vehicle', 'driver']);
            $this->history->handle('job', (string) $job->ulid, 'updated', $old, $this->snapshot($job));

            return $job;
        });
    }

    public function cancel(Job $job, string $reason): Job
    {
        return DB::transaction(function () use ($job, $reason): Job {
            $job = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();
            $job->load(['vehicle', 'driver']);

            if ($job->isCancelled()) {
                throw new ConflictHttpException('This job is already cancelled.');
            }

            $old = $this->snapshot($job);
            $job->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $job->load(['vehicle', 'driver']);
            $this->history->handle('job', (string) $job->ulid, 'cancelled', $old, $this->snapshot($job), $reason);

            return $job;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(Job $job): array
    {
        return [
            'purpose' => $job->purpose,
            'destination' => $job->destination,
            'planned_start' => $job->planned_start->utc()->toIso8601String(),
            'planned_end' => $job->planned_end->utc()->toIso8601String(),
            'vehicle' => $job->vehicle->ulid,
            'driver' => $job->driver->ulid,
            'warnings_confirmed' => $job->warnings_confirmed,
            'cancelled' => $job->isCancelled(),
        ];
    }

    /**
     * @param  array{purpose: string, destination: string, planned_start: string, planned_end: string, vehicle: string, driver: string, confirm_warnings?: bool}  $input
     * @return array{0: Vehicle, 1: Driver, 2: string, 3: string}
     */
    private function resolve(array $input): array
    {
        $vehicle = Vehicle::query()->where('ulid', $input['vehicle'])->lockForUpdate()->first();
        $driver = Driver::query()->where('ulid', $input['driver'])->lockForUpdate()->first();

        if (! $vehicle instanceof Vehicle) {
            throw ValidationException::withMessages(['vehicle' => ['Choose a vehicle that exists.']]);
        }

        if (! $driver instanceof Driver) {
            throw ValidationException::withMessages(['driver' => ['Choose a driver that exists.']]);
        }

        $start = Carbon::parse($input['planned_start'])->utc();
        $end = Carbon::parse($input['planned_end'])->utc();

        if ($end->lte($start)) {
            throw ValidationException::withMessages([
                'planned_end' => ['The planned end must be after the planned start.'],
            ]);
        }

        return [$vehicle, $driver, $start->toIso8601String(), $end->toIso8601String()];
    }

    /**
     * @param  array{purpose: string, destination: string, planned_start: string, planned_end: string, vehicle: string, driver: string, confirm_warnings?: bool}  $input
     */
    private function write(Job $job, array $input, Vehicle $vehicle, Driver $driver, string $start, string $end): Job
    {
        $warnings = $this->assignmentCheck->warnings($vehicle, $driver);

        try {
            $job->fill([
                'purpose' => $input['purpose'],
                'destination' => $input['destination'],
                'planned_start' => $start,
                'planned_end' => $end,
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'warnings_confirmed' => $warnings !== [] && (bool) ($input['confirm_warnings'] ?? false),
            ])->save();
        } catch (QueryException $exception) {
            if ($this->overlap($exception)) {
                throw new ConflictHttpException('This vehicle or driver is already booked.');
            }

            throw $exception;
        }

        return $job;
    }

    private function overlap(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'jobs_vehicle_no_overlap')
            || str_contains($exception->getMessage(), 'jobs_driver_no_overlap');
    }
}

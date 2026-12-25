<?php

namespace App\Modules\Jobs\Support;

use App\Modules\Drivers\Models\Driver;
use App\Modules\Jobs\Models\Job;
use App\Modules\Services\Support\ServiceStatus;
use App\Modules\Vehicles\Enums\VehicleDocumentType;
use App\Modules\Vehicles\Enums\VehicleStatus;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use App\Support\ConfirmationRequiredException;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AssignmentCheck
{
    /**
     * @return list<string>
     */
    public function warnings(Vehicle $vehicle, Driver $driver): array
    {
        $warnings = [];

        if ($vehicle->status === VehicleStatus::Disposed) {
            $warnings[] = 'This vehicle is disposed.';
        }

        if ($vehicle->isCancelled()) {
            $warnings[] = 'This vehicle is cancelled.';
        }

        if ($driver->isCancelled()) {
            $warnings[] = 'This driver is cancelled.';
        }

        if ($this->currentDocument($vehicle, VehicleDocumentType::Insurance) === null) {
            $warnings[] = 'This vehicle has no current insurance.';
        }

        if ($this->currentDocument($vehicle, VehicleDocumentType::RevenueLicence) === null) {
            $warnings[] = 'This vehicle has no current revenue licence.';
        }

        return $warnings;
    }

    public function assertAssignable(
        Vehicle $vehicle,
        Driver $driver,
        string $plannedStart,
        string $plannedEnd,
        bool $confirmWarnings,
        ?Job $ignore = null,
    ): void {
        if ($vehicle->status === VehicleStatus::UnderRepair) {
            throw new ConflictHttpException('This vehicle is under repair.');
        }

        if (ServiceStatus::blocks($vehicle)) {
            throw new ConflictHttpException('This vehicle is past the service grace period.');
        }

        $insurance = $this->currentDocument($vehicle, VehicleDocumentType::Insurance);
        if ($insurance instanceof VehicleDocument && $this->expired($insurance->expires_on->toDateString())) {
            throw new ConflictHttpException('This vehicle has expired insurance.');
        }

        $revenue = $this->currentDocument($vehicle, VehicleDocumentType::RevenueLicence);
        if ($revenue instanceof VehicleDocument && $this->expired($revenue->expires_on->toDateString())) {
            throw new ConflictHttpException('This vehicle has an expired revenue licence.');
        }

        if ($this->expired($driver->licence_expiry->toDateString())) {
            throw new ConflictHttpException('This driver has an expired licence.');
        }

        if ($driver->not_working) {
            throw new ConflictHttpException('This driver is on leave or not working.');
        }

        if ($this->booked('vehicle_id', $vehicle->id, $plannedStart, $plannedEnd, $ignore)) {
            throw new ConflictHttpException('This vehicle is already booked.');
        }

        if ($this->booked('driver_id', $driver->id, $plannedStart, $plannedEnd, $ignore)) {
            throw new ConflictHttpException('This driver is already booked.');
        }

        $warnings = $this->warnings($vehicle, $driver);
        if ($warnings !== [] && ! $confirmWarnings) {
            throw new ConfirmationRequiredException($warnings);
        }
    }

    private function currentDocument(Vehicle $vehicle, VehicleDocumentType $type): ?VehicleDocument
    {
        return VehicleDocument::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('type', $type)
            ->where('current', true)
            ->first();
    }

    private function expired(string $expiresOn): bool
    {
        $today = Carbon::now(config('app.business_timezone'))->toDateString();

        return $expiresOn < $today;
    }

    private function booked(string $column, int $id, string $plannedStart, string $plannedEnd, ?Job $ignore): bool
    {
        $start = Carbon::parse($plannedStart);
        $end = Carbon::parse($plannedEnd);

        return Job::query()
            ->where($column, $id)
            ->whereNull('cancelled_at')
            ->when($ignore instanceof Job, fn ($query) => $query->whereKeyNot($ignore->id))
            ->where('planned_start', '<', $end)
            ->where('planned_end', '>', $start)
            ->exists();
    }
}

<?php

namespace App\Modules\Repairs\Actions;

use App\Modules\Expenses\Support\ExpenseLookups;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Repairs\Models\Repair;
use App\Modules\Vehicles\Actions\CreateVehicle;
use App\Modules\Vehicles\Enums\VehicleStatus;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveRepair
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly ExpenseLookups $lookups,
        private readonly CreateVehicle $vehicles,
    ) {}

    /**
     * @param  array{vehicle: string, garage: string, started_on: string, work_done: string, parts: string}  $input
     */
    public function create(array $input): Repair
    {
        return DB::transaction(function () use ($input): Repair {
            $vehicle = $this->lookups->vehicle($input['vehicle']);
            $vehicle = Vehicle::query()->whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);
            $this->assertNoOpenRepair($vehicle);

            $garage = $this->lookups->listItem($input['garage'], ListName::Garages, 'garage');
            $repair = new Repair;
            $repair->fill([
                'vehicle_id' => $vehicle->id,
                'garage_id' => $garage->id,
                'started_on' => $input['started_on'],
                'work_done' => $input['work_done'],
                'parts' => $input['parts'],
            ])->save();

            $this->setVehicleStatus($vehicle, VehicleStatus::UnderRepair);
            $repair->load(['vehicle', 'garage', 'invoices']);
            $this->history->handle('repair', (string) $repair->ulid, 'created', null, $this->snapshot($repair));

            return $repair;
        });
    }

    /**
     * @param  array{vehicle: string, garage: string, started_on: string, work_done: string, parts: string}  $input
     */
    public function update(Repair $repair, array $input): Repair
    {
        return DB::transaction(function () use ($repair, $input): Repair {
            $repair = Repair::query()->whereKey($repair->id)->lockForUpdate()->firstOrFail();
            $repair->load(['vehicle', 'garage', 'invoices']);
            $this->assertEditable($repair);

            $vehicle = $this->lookups->vehicle($input['vehicle']);
            if ($vehicle->id !== $repair->vehicle_id) {
                throw ValidationException::withMessages([
                    'vehicle' => ['A repair stays on the vehicle it was opened for.'],
                ]);
            }

            $garage = $this->lookups->listItem($input['garage'], ListName::Garages, 'garage', $repair->garage_id);
            $old = $this->snapshot($repair);
            $repair->fill([
                'garage_id' => $garage->id,
                'started_on' => $input['started_on'],
                'work_done' => $input['work_done'],
                'parts' => $input['parts'],
            ])->save();
            $repair->load(['vehicle', 'garage', 'invoices']);
            $this->history->handle('repair', (string) $repair->ulid, 'updated', $old, $this->snapshot($repair));

            return $repair;
        });
    }

    public function close(Repair $repair, string $endedOn): Repair
    {
        return DB::transaction(function () use ($repair, $endedOn): Repair {
            $repair = Repair::query()->whereKey($repair->id)->lockForUpdate()->firstOrFail();
            $repair->load(['vehicle.vehicleType', 'vehicle.vehicleGroup', 'vehicle.fuelType', 'garage', 'invoices']);
            $this->assertEditable($repair);

            if ($endedOn < $repair->started_on->toDateString()) {
                throw ValidationException::withMessages([
                    'ended_on' => ['The end date cannot be before the start date.'],
                ]);
            }

            $old = $this->snapshot($repair);
            $repair->forceFill([
                'ended_on' => $endedOn,
                'closed_at' => now(),
            ])->save();
            $this->setVehicleStatus($repair->vehicle, VehicleStatus::Available);
            $repair->load(['vehicle', 'garage', 'invoices']);
            $this->history->handle('repair', (string) $repair->ulid, 'closed', $old, $this->snapshot($repair));

            return $repair;
        });
    }

    public function cancel(Repair $repair, string $reason): Repair
    {
        return DB::transaction(function () use ($repair, $reason): Repair {
            $repair = Repair::query()->whereKey($repair->id)->lockForUpdate()->firstOrFail();
            $repair->load(['vehicle.vehicleType', 'vehicle.vehicleGroup', 'vehicle.fuelType', 'garage', 'invoices']);

            if ($repair->isCancelled()) {
                throw new ConflictHttpException('This repair is already cancelled.');
            }

            $wasOpen = $repair->isOpen();
            $old = $this->snapshot($repair);
            $repair->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            if ($wasOpen) {
                $this->setVehicleStatus($repair->vehicle, VehicleStatus::Available);
            }
            $repair->load(['vehicle', 'garage', 'invoices']);
            $this->history->handle('repair', (string) $repair->ulid, 'cancelled', $old, $this->snapshot($repair), $reason);

            return $repair;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(Repair $repair): array
    {
        return [
            'vehicle' => $repair->vehicle->ulid,
            'garage' => $repair->garage->ulid,
            'started_on' => $repair->started_on->toDateString(),
            'ended_on' => $repair->ended_on?->toDateString(),
            'work_done' => $repair->work_done,
            'parts' => $repair->parts,
            'closed' => $repair->isClosed(),
            'cancelled' => $repair->isCancelled(),
            'invoices' => $repair->invoices->pluck('ulid')->values()->all(),
        ];
    }

    private function assertEditable(Repair $repair): void
    {
        if ($repair->isCancelled()) {
            throw new ConflictHttpException('This repair is cancelled.');
        }
        if ($repair->isClosed()) {
            throw new ConflictHttpException('This repair is closed.');
        }
    }

    private function assertNoOpenRepair(Vehicle $vehicle): void
    {
        $open = Repair::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('closed_at')
            ->whereNull('cancelled_at')
            ->exists();
        if ($open) {
            throw new ConflictHttpException('This vehicle already has an open repair.');
        }
    }

    private function setVehicleStatus(Vehicle $vehicle, VehicleStatus $status): void
    {
        $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);
        if ($vehicle->status === $status) {
            return;
        }

        $old = $this->vehicles->snapshot($vehicle);
        $vehicle->forceFill(['status' => $status])->save();
        $vehicle->load(['vehicleType', 'vehicleGroup', 'fuelType']);
        $this->history->handle('vehicle', (string) $vehicle->ulid, 'updated', $old, $this->vehicles->snapshot($vehicle));
    }
}

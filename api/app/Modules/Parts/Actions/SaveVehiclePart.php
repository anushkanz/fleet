<?php

namespace App\Modules\Parts\Actions;

use App\Modules\Expenses\Support\ExpenseLookups;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Parts\Enums\PartKind;
use App\Modules\Parts\Models\VehiclePart;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveVehiclePart
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly ExpenseLookups $lookups,
    ) {}

    /**
     * @param  array{vehicle: string, kind: string, fitted_on: string, fitted_mileage: int, position: string, life_km: int, life_months: int}  $input
     */
    public function create(array $input): VehiclePart
    {
        return DB::transaction(function () use ($input): VehiclePart {
            $vehicle = $this->lookups->vehicle($input['vehicle']);
            $vehicle = Vehicle::query()->whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $this->assertMileage($vehicle, $input['fitted_mileage']);

            $part = VehiclePart::query()->create([
                'vehicle_id' => $vehicle->id,
                'kind' => PartKind::from($input['kind']),
                'fitted_on' => $input['fitted_on'],
                'fitted_mileage' => $input['fitted_mileage'],
                'position' => $input['position'],
                'life_km' => $input['life_km'],
                'life_months' => $input['life_months'],
            ]);
            $part->load('vehicle');
            $this->history->handle('vehicle_part', (string) $part->ulid, 'created', null, $this->snapshot($part));

            return $part;
        });
    }

    /**
     * @param  array{vehicle: string, kind: string, fitted_on: string, fitted_mileage: int, position: string, life_km: int, life_months: int}  $input
     */
    public function update(VehiclePart $part, array $input): VehiclePart
    {
        return DB::transaction(function () use ($part, $input): VehiclePart {
            $part = VehiclePart::query()->whereKey($part->id)->lockForUpdate()->firstOrFail();
            $part->load('vehicle');
            $this->assertCurrent($part);

            $vehicle = $this->lookups->vehicle($input['vehicle']);
            if ($vehicle->id !== $part->vehicle_id) {
                throw ValidationException::withMessages([
                    'vehicle' => ['A tyre or battery stays on the vehicle it was fitted to.'],
                ]);
            }
            if ($input['kind'] !== $part->kind->value) {
                throw ValidationException::withMessages([
                    'kind' => ['A tyre or battery keeps the kind it was saved with.'],
                ]);
            }
            $this->assertMileage($part->vehicle, $input['fitted_mileage']);

            $old = $this->snapshot($part);
            $part->fill([
                'fitted_on' => $input['fitted_on'],
                'fitted_mileage' => $input['fitted_mileage'],
                'position' => $input['position'],
                'life_km' => $input['life_km'],
                'life_months' => $input['life_months'],
            ])->save();
            $this->history->handle('vehicle_part', (string) $part->ulid, 'updated', $old, $this->snapshot($part));

            return $part;
        });
    }

    /**
     * @param  array{fitted_on: string, fitted_mileage: int, position: string, life_km: int, life_months: int}  $input
     */
    public function replace(VehiclePart $part, array $input): VehiclePart
    {
        return DB::transaction(function () use ($part, $input): VehiclePart {
            $part = VehiclePart::query()->whereKey($part->id)->lockForUpdate()->firstOrFail();
            $part->load('vehicle');
            $this->assertCurrent($part);
            $this->assertMileage($part->vehicle, $input['fitted_mileage']);

            $replacement = VehiclePart::query()->create([
                'vehicle_id' => $part->vehicle_id,
                'kind' => $part->kind,
                'fitted_on' => $input['fitted_on'],
                'fitted_mileage' => $input['fitted_mileage'],
                'position' => $input['position'],
                'life_km' => $input['life_km'],
                'life_months' => $input['life_months'],
            ]);
            $old = $this->snapshot($part);
            $part->forceFill([
                'replaced_at' => now(),
                'replaced_by_id' => $replacement->id,
            ])->save();
            $replacement->load('vehicle');
            $this->history->handle('vehicle_part', (string) $part->ulid, 'replaced', $old, $this->snapshot($part));
            $this->history->handle('vehicle_part', (string) $replacement->ulid, 'created', null, $this->snapshot($replacement));

            return $replacement;
        });
    }

    public function cancel(VehiclePart $part, string $reason): VehiclePart
    {
        return DB::transaction(function () use ($part, $reason): VehiclePart {
            $part = VehiclePart::query()->whereKey($part->id)->lockForUpdate()->firstOrFail();
            $part->load('vehicle');

            if ($part->isCancelled()) {
                throw new ConflictHttpException('This tyre or battery is already cancelled.');
            }

            $old = $this->snapshot($part);
            $part->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $this->history->handle('vehicle_part', (string) $part->ulid, 'cancelled', $old, $this->snapshot($part), $reason);

            return $part;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(VehiclePart $part): array
    {
        return [
            'vehicle' => $part->vehicle->ulid,
            'kind' => $part->kind->value,
            'fitted_on' => $part->fitted_on->toDateString(),
            'fitted_mileage' => $part->fitted_mileage,
            'position' => $part->position,
            'life_km' => $part->life_km,
            'life_months' => $part->life_months,
            'replaced' => $part->isReplaced(),
            'cancelled' => $part->isCancelled(),
        ];
    }

    private function assertCurrent(VehiclePart $part): void
    {
        if ($part->isCancelled()) {
            throw new ConflictHttpException('This tyre or battery is cancelled.');
        }

        if ($part->isReplaced()) {
            throw new ConflictHttpException('This tyre or battery has been replaced.');
        }
    }

    private function assertMileage(Vehicle $vehicle, int $mileage): void
    {
        if ($mileage > $vehicle->current_mileage) {
            throw ValidationException::withMessages([
                'fitted_mileage' => ['The fitted mileage cannot be higher than the vehicle current mileage.'],
            ]);
        }
    }
}

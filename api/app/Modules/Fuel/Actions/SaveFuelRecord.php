<?php

namespace App\Modules\Fuel\Actions;

use App\Modules\Fuel\Enums\FuelMethod;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveFuelRecord
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly LinkFuelExpense $link,
    ) {}

    /**
     * @param  array{date: string, vehicle: string, mileage: int, litres: mixed, cost: int, full_tank: bool, method: string, card_last_four?: string|null, supplier?: string|null, supplier_name?: string|null}  $input
     */
    public function create(array $input): FuelRecord
    {
        return DB::transaction(function () use ($input): FuelRecord {
            $vehicle = $this->vehicle($input['vehicle']);
            $record = $this->write(new FuelRecord, $input, $vehicle);
            $record->load(['vehicle', 'supplier']);
            $this->history->handle('fuel', (string) $record->ulid, 'created', null, $this->snapshot($record));
            $this->link->created($record);

            return $record;
        });
    }

    /**
     * @param  array{date: string, vehicle: string, mileage: int, litres: mixed, cost: int, full_tank: bool, method: string, card_last_four?: string|null, supplier?: string|null, supplier_name?: string|null}  $input
     */
    public function update(FuelRecord $record, array $input): FuelRecord
    {
        return DB::transaction(function () use ($record, $input): FuelRecord {
            $record = FuelRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $record->load(['vehicle', 'supplier']);

            if ($record->isCancelled()) {
                throw new ConflictHttpException('This fuel record is cancelled.');
            }

            $old = $this->snapshot($record);
            $vehicle = $this->vehicle($input['vehicle']);
            $record = $this->write($record, $input, $vehicle);
            $record->load(['vehicle', 'supplier']);
            $this->history->handle('fuel', (string) $record->ulid, 'updated', $old, $this->snapshot($record));
            $this->link->updated($record);

            return $record;
        });
    }

    public function cancel(FuelRecord $record, string $reason): FuelRecord
    {
        return DB::transaction(function () use ($record, $reason): FuelRecord {
            $record = FuelRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $record->load(['vehicle', 'supplier']);

            if ($record->isCancelled()) {
                throw new ConflictHttpException('This fuel record is already cancelled.');
            }

            $this->link->cancelled($record, $reason);

            $old = $this->snapshot($record);
            $record->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $record->load(['vehicle', 'supplier']);
            $this->history->handle('fuel', (string) $record->ulid, 'cancelled', $old, $this->snapshot($record), $reason);

            return $record;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(FuelRecord $record): array
    {
        return [
            'date' => $record->fuel_date->toDateString(),
            'vehicle' => $record->vehicle->ulid,
            'mileage' => $record->mileage,
            'litres' => FuelLitres::format($record->litres_hundredths),
            'cost' => $record->cost_cents,
            'full_tank' => $record->full_tank,
            'method' => $record->method->value,
            'card_last_four' => $record->card_last_four,
            'supplier' => $record->supplier?->ulid,
            'cancelled' => $record->isCancelled(),
        ];
    }

    /**
     * @param  array{date: string, vehicle: string, mileage: int, litres: mixed, cost: int, full_tank: bool, method: string, card_last_four?: string|null, supplier?: string|null, supplier_name?: string|null}  $input
     */
    private function write(FuelRecord $record, array $input, Vehicle $vehicle): FuelRecord
    {
        $method = FuelMethod::from($input['method']);
        $lastFour = $method === FuelMethod::Card ? ($input['card_last_four'] ?? null) : null;
        $supplier = $this->link->supplier($input, $record->supplier_id);

        $record->fill([
            'fuel_date' => $input['date'],
            'vehicle_id' => $vehicle->id,
            'mileage' => $input['mileage'],
            'litres_hundredths' => FuelLitres::hundredths($input['litres']),
            'cost_cents' => $input['cost'],
            'full_tank' => $input['full_tank'],
            'method' => $method,
            'card_last_four' => $lastFour,
            'supplier_id' => $supplier->id,
        ])->save();

        return $record;
    }

    private function vehicle(string $ulid): Vehicle
    {
        $vehicle = Vehicle::query()->where('ulid', $ulid)->first();

        if (! $vehicle instanceof Vehicle) {
            throw ValidationException::withMessages([
                'vehicle' => ['Choose a vehicle.'],
            ]);
        }

        if ($vehicle->isCancelled()) {
            throw new ConflictHttpException('This vehicle is cancelled.');
        }

        return $vehicle;
    }
}

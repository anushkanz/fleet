<?php

namespace App\Modules\Fuel\Actions;

use App\Models\User;
use App\Modules\Fuel\Enums\FuelMethod;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Months\Support\MonthLock;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveFuelRecord
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly LinkFuelExpense $link,
        private readonly MonthLock $months,
    ) {}

    /**
     * @param  array{date: string, vehicle: string, mileage: int, litres: mixed, cost: int, full_tank: bool, method: string, card_last_four?: string|null, coupon_code?: string|null, supplier?: string|null, supplier_name?: string|null, reason?: string|null}  $input
     */
    public function create(array $input, User $user): FuelRecord
    {
        return DB::transaction(function () use ($input, $user): FuelRecord {
            $lock = $this->months->guard($user, [$input['date']], $input['reason'] ?? null);
            $vehicle = $this->vehicle($input['vehicle']);
            $record = $this->write(new FuelRecord, $input, $vehicle);
            $record->load(['vehicle', 'supplier']);
            $this->history->handle('fuel', (string) $record->ulid, 'created', null, $this->snapshot($record), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'fuel', (string) $record->ulid, 'created', $lock['reason']);
            $this->link->created($record, $lock['reason']);

            return $record;
        });
    }

    /**
     * @param  array{date: string, vehicle: string, mileage: int, litres: mixed, cost: int, full_tank: bool, method: string, card_last_four?: string|null, coupon_code?: string|null, supplier?: string|null, supplier_name?: string|null, reason?: string|null}  $input
     */
    public function update(FuelRecord $record, array $input, User $user): FuelRecord
    {
        return DB::transaction(function () use ($record, $input, $user): FuelRecord {
            $record = FuelRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $record->load(['vehicle', 'supplier']);

            if ($record->isCancelled()) {
                throw new ConflictHttpException('This fuel record is cancelled.');
            }

            $lock = $this->months->guard($user, [$record->fuel_date->toDateString(), $input['date']], $input['reason'] ?? null);
            $old = $this->snapshot($record);
            $vehicle = $this->vehicle($input['vehicle']);
            $record = $this->write($record, $input, $vehicle);
            $record->load(['vehicle', 'supplier']);
            $this->history->handle('fuel', (string) $record->ulid, 'updated', $old, $this->snapshot($record), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'fuel', (string) $record->ulid, 'updated', $lock['reason']);
            $this->link->updated($record, $lock['reason']);

            return $record;
        });
    }

    public function cancel(FuelRecord $record, string $reason, User $user): FuelRecord
    {
        return DB::transaction(function () use ($record, $reason, $user): FuelRecord {
            $record = FuelRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $record->load(['vehicle', 'supplier']);

            if ($record->isCancelled()) {
                throw new ConflictHttpException('This fuel record is already cancelled.');
            }

            $lock = $this->months->guard($user, [$record->fuel_date->toDateString()], $reason);
            $this->link->cancelled($record, $reason);

            $old = $this->snapshot($record);
            $record->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $record->load(['vehicle', 'supplier']);
            $this->history->handle('fuel', (string) $record->ulid, 'cancelled', $old, $this->snapshot($record), $reason);
            $this->months->listChange($user, $lock['months'], 'fuel', (string) $record->ulid, 'cancelled', $lock['reason']);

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
            'coupon_code' => $record->coupon_code,
            'supplier' => $record->supplier?->ulid,
            'cancelled' => $record->isCancelled(),
        ];
    }

    /**
     * @param  array{date: string, vehicle: string, mileage: int, litres: mixed, cost: int, full_tank: bool, method: string, card_last_four?: string|null, coupon_code?: string|null, supplier?: string|null, supplier_name?: string|null}  $input
     */
    private function write(FuelRecord $record, array $input, Vehicle $vehicle): FuelRecord
    {
        $method = FuelMethod::from($input['method']);
        $lastFour = $method === FuelMethod::Card ? ($input['card_last_four'] ?? null) : null;
        $coupon = $method === FuelMethod::Coupon ? trim((string) ($input['coupon_code'] ?? '')) : null;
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
            'coupon_code' => $coupon === '' ? null : $coupon,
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

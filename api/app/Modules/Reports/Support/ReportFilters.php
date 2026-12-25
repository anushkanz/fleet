<?php

namespace App\Modules\Reports\Support;

use App\Modules\Drivers\Models\Driver;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Validation\ValidationException;

class ReportFilters
{
    public function __construct(
        public readonly ReportPeriod $period,
        public readonly ?Vehicle $vehicle,
        public readonly ?ListItem $group,
        public readonly ?Driver $driver,
    ) {}

    /**
     * @param  array{from: string, to: string, vehicle?: string|null, group?: string|null, driver?: string|null}  $input
     */
    public static function fromInput(array $input): self
    {
        $vehicle = null;
        if (($input['vehicle'] ?? null) !== null && $input['vehicle'] !== '') {
            $vehicle = Vehicle::query()->where('ulid', $input['vehicle'])->first();
            if ($vehicle === null) {
                throw ValidationException::withMessages(['vehicle' => 'That vehicle was not found.']);
            }
        }

        $group = null;
        if (($input['group'] ?? null) !== null && $input['group'] !== '') {
            $group = ListItem::query()->where('list', ListName::VehicleGroups)->where('ulid', $input['group'])->first();
            if ($group === null) {
                throw ValidationException::withMessages(['group' => 'That vehicle group was not found.']);
            }
        }

        $driver = null;
        if (($input['driver'] ?? null) !== null && $input['driver'] !== '') {
            $driver = Driver::query()->where('ulid', $input['driver'])->first();
            if ($driver === null) {
                throw ValidationException::withMessages(['driver' => 'That driver was not found.']);
            }
        }

        return new self(
            ReportPeriod::fromDates($input['from'], $input['to']),
            $vehicle,
            $group,
            $driver,
        );
    }

    public function forPeriod(ReportPeriod $period): self
    {
        return new self($period, $this->vehicle, $this->group, $this->driver);
    }

    /** @return array{vehicle: string|null, group: string|null, driver: string|null} */
    public function payload(): array
    {
        return [
            'vehicle' => $this->vehicle?->ulid,
            'group' => $this->group?->ulid,
            'driver' => $this->driver?->ulid,
        ];
    }
}

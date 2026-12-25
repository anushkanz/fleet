<?php

namespace App\Modules\Reports\Support;

use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Fuel\Support\FuelFigures;
use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\Jobs\Models\Job;
use App\Modules\Repairs\Models\Repair;
use App\Modules\Trips\Models\Trip;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use App\Modules\Vehicles\Support\DocumentExpiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ControlReports
{
    public function __construct(private readonly FuelFigures $fuelFigures) {}

    /** @return array<string, mixed> */
    public function fuel(ReportFilters $filters): array
    {
        $current = $this->unusualFills($filters);
        $previous = $this->unusualFills($filters->forPeriod($filters->period->previous()));

        return [
            'period' => $filters->period->payload(),
            'previous_period' => $filters->period->previous()->payload(),
            'filters' => $filters->payload(),
            'current' => ['unusual_count' => count($current['fills'])],
            'previous' => ['unusual_count' => count($previous['fills'])],
            'fills' => $current['fills'],
            'separate' => ['cancelled_fills' => $current['cancelled']],
        ];
    }

    /** @return array<string, mixed> */
    public function renewals(ReportFilters $filters): array
    {
        $documents = $this->renewalDocuments($filters);
        $counts = [
            'expiring_7' => 0,
            'expiring_14' => 0,
            'expiring_30' => 0,
        ];
        foreach ($documents as $document) {
            $status = $document['expiry_status'];
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return [
            'as_of' => Carbon::now(config('app.business_timezone'))->toDateString(),
            'period' => $filters->period->payload(),
            'filters' => $filters->payload(),
            'current' => [
                ...$counts,
                'due_count' => count($documents),
            ],
            'documents' => $documents,
        ];
    }

    /** @return array<string, mixed> */
    public function use(ReportFilters $filters): array
    {
        $current = $this->useFigures($filters);
        $previous = $this->useFigures($filters->forPeriod($filters->period->previous()));

        return [
            'period' => $filters->period->payload(),
            'previous_period' => $filters->period->previous()->payload(),
            'filters' => $filters->payload(),
            'current' => $current['totals'],
            'previous' => $previous['totals'],
            'vehicles' => $current['vehicles'],
        ];
    }

    /**
     * @return array{fills: list<array<string, mixed>>, cancelled: list<array<string, mixed>>}
     */
    private function unusualFills(ReportFilters $filters): array
    {
        $fills = [];
        $cancelled = [];
        $records = FuelRecord::query()
            ->with('vehicle')
            ->whereBetween('fuel_date', [$filters->period->from->toDateString(), $filters->period->to->toDateString()])
            ->when($filters->vehicle !== null, fn (Builder $query) => $query->where('vehicle_id', $filters->vehicle->id))
            ->when($filters->group !== null, fn (Builder $query) => $query->whereHas(
                'vehicle',
                fn (Builder $vehicle) => $vehicle->where('vehicle_group_id', $filters->group->id),
            ))
            ->orderBy('fuel_date')
            ->orderBy('id')
            ->get();

        foreach ($records as $record) {
            $entry = $this->fuelEntry($record);
            if ($record->isCancelled()) {
                $cancelled[] = $entry;

                continue;
            }

            $warnings = $this->fuelFigures->forRecord($record)['warnings'];
            if (collect($warnings)->contains(fn (array $warning): bool => $warning['code'] === 'unusual_use')) {
                $fills[] = [
                    ...$entry,
                    'km_per_litre' => $this->fuelFigures->forRecord($record)['km_per_litre'],
                ];
            }
        }

        return ['fills' => $fills, 'cancelled' => $cancelled];
    }

    /** @return list<array<string, mixed>> */
    private function renewalDocuments(ReportFilters $filters): array
    {
        $due = ['expiring_7', 'expiring_14', 'expiring_30'];

        return VehicleDocument::query()
            ->with('vehicle')
            ->where('current', true)
            ->whereNull('cancelled_at')
            ->when($filters->vehicle !== null, fn (Builder $query) => $query->where('vehicle_id', $filters->vehicle->id))
            ->when($filters->group !== null, fn (Builder $query) => $query->whereHas(
                'vehicle',
                fn (Builder $vehicle) => $vehicle->where('vehicle_group_id', $filters->group->id),
            ))
            ->orderBy('expires_on')
            ->orderBy('id')
            ->get()
            ->map(function (VehicleDocument $document) use ($due): ?array {
                $status = DocumentExpiry::status($document->expires_on->toDateString());
                if (! in_array($status, $due, true)) {
                    return null;
                }

                return [
                    'id' => $document->ulid,
                    'vehicle' => $document->vehicle->ulid,
                    'registration_number' => $document->vehicle->registration_number,
                    'type' => $document->type->value,
                    'number' => $document->number,
                    'expires_on' => $document->expires_on->toDateString(),
                    'expiry_status' => $status,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array{totals: array{used_days: int, idle_days: int, under_repair_days: int}, vehicles: list<array<string, mixed>>}
     */
    private function useFigures(ReportFilters $filters): array
    {
        $vehicles = $this->vehicles($filters);
        $days = $this->days($filters->period);
        $rows = [];
        $totals = ['used_days' => 0, 'idle_days' => 0, 'under_repair_days' => 0];

        foreach ($vehicles as $vehicle) {
            $used = 0;
            foreach ($days as $day) {
                if ($this->usedOn($vehicle, $day, $filters)) {
                    $used++;
                }
            }
            $idle = count($days) - $used;
            $underRepair = $this->underRepairDays($vehicle, $filters->period);
            $rows[] = [
                'id' => $vehicle->ulid,
                'registration_number' => $vehicle->registration_number,
                'used_days' => $used,
                'idle_days' => $idle,
                'under_repair_days' => $underRepair,
            ];
            $totals['used_days'] += $used;
            $totals['idle_days'] += $idle;
            $totals['under_repair_days'] += $underRepair;
        }

        return ['totals' => $totals, 'vehicles' => $rows];
    }

    /** @return Collection<int, Vehicle> */
    private function vehicles(ReportFilters $filters): Collection
    {
        return Vehicle::query()
            ->when($filters->vehicle !== null, fn (Builder $query) => $query->where('id', $filters->vehicle->id))
            ->when($filters->group !== null, fn (Builder $query) => $query->where('vehicle_group_id', $filters->group->id))
            ->orderBy('registration_number')
            ->get();
    }

    /** @return list<string> */
    private function days(ReportPeriod $period): array
    {
        $days = [];
        $day = $period->from->copy();
        while ($day->lte($period->to)) {
            $days[] = $day->toDateString();
            $day->addDay();
        }

        return $days;
    }

    private function usedOn(Vehicle $vehicle, string $day, ReportFilters $filters): bool
    {
        $trip = Trip::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('cancelled_at')
            ->whereDate('trip_date', $day)
            ->when($filters->driver !== null, fn (Builder $query) => $query->where('driver_id', $filters->driver->id))
            ->exists();
        if ($trip) {
            return true;
        }

        $dayStart = Carbon::parse($day, 'Asia/Colombo')->startOfDay();
        $dayEnd = $dayStart->copy()->endOfDay();

        return Job::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('cancelled_at')
            ->where('planned_start', '<=', $dayEnd)
            ->where('planned_end', '>=', $dayStart)
            ->when($filters->driver !== null, fn (Builder $query) => $query->where('driver_id', $filters->driver->id))
            ->exists();
    }

    private function underRepairDays(Vehicle $vehicle, ReportPeriod $period): int
    {
        $today = Carbon::now(config('app.business_timezone'))->toDateString();
        $count = 0;
        $repairs = Repair::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('cancelled_at')
            ->get();

        foreach ($this->days($period) as $day) {
            foreach ($repairs as $repair) {
                $end = $repair->ended_on?->toDateString() ?? $today;
                if ($repair->started_on->toDateString() <= $day && $end >= $day) {
                    $count++;
                    break;
                }
            }
        }

        return $count;
    }

    /** @return array<string, mixed> */
    private function fuelEntry(FuelRecord $record): array
    {
        return [
            'id' => $record->ulid,
            'date' => $record->fuel_date->toDateString(),
            'vehicle' => $record->vehicle->ulid,
            'registration_number' => $record->vehicle->registration_number,
            'litres' => FuelLitres::format($record->litres_hundredths),
            'cancelled' => $record->isCancelled(),
        ];
    }
}

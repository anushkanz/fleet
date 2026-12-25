<?php

namespace App\Modules\Reports\Support;

use App\Modules\Drivers\Models\Driver;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\Incidents\Models\Incident;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Trips\Models\Trip;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportFigures
{
    /**
     * @return array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}
     */
    public function lookups(): array
    {
        return [
            'vehicles' => Vehicle::query()
                ->with('vehicleGroup')
                ->orderBy('registration_number')
                ->get()
                ->map(fn (Vehicle $vehicle): array => [
                    'id' => $vehicle->ulid,
                    'registration_number' => $vehicle->registration_number,
                    'group' => [
                        'id' => $vehicle->vehicleGroup->ulid,
                        'name' => $vehicle->vehicleGroup->name,
                    ],
                ])
                ->values()
                ->all(),
            'groups' => ListItem::query()
                ->where('list', ListName::VehicleGroups)
                ->orderBy('name')
                ->get()
                ->map(fn (ListItem $group): array => [
                    'id' => $group->ulid,
                    'name' => $group->name,
                ])
                ->values()
                ->all(),
            'drivers' => Driver::query()
                ->orderBy('name')
                ->get()
                ->map(fn (Driver $driver): array => [
                    'id' => $driver->ulid,
                    'name' => $driver->name,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fleet(ReportFilters $filters): array
    {
        return $this->withComparison($filters, fn (ReportFilters $slice): array => $this->summary($slice));
    }

    /**
     * @return array<string, mixed>
     */
    public function vehicles(ReportFilters $filters): array
    {
        $vehicles = $this->vehiclesQuery($filters)->orderBy('registration_number')->get();

        return [
            'period' => $filters->period->payload(),
            'previous_period' => $filters->period->previous()->payload(),
            'filters' => $filters->payload(),
            'vehicles' => $vehicles->map(function (Vehicle $vehicle) use ($filters): array {
                $slice = new ReportFilters($filters->period, $vehicle, $filters->group, $filters->driver);

                return [
                    'id' => $vehicle->ulid,
                    'registration_number' => $vehicle->registration_number,
                    'group' => [
                        'id' => $vehicle->vehicleGroup->ulid,
                        'name' => $vehicle->vehicleGroup->name,
                    ],
                    'current' => $this->figures($slice),
                    'previous' => $this->figures($slice->forPeriod($filters->period->previous())),
                ];
            })->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function vehicle(ReportFilters $filters, Vehicle $vehicle): array
    {
        $slice = new ReportFilters($filters->period, $vehicle, $filters->group, $filters->driver);

        return [
            'vehicle' => [
                'id' => $vehicle->ulid,
                'registration_number' => $vehicle->registration_number,
            ],
            ...$this->withComparison($slice, fn (ReportFilters $periodSlice): array => $this->summary($periodSlice)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function groups(ReportFilters $filters): array
    {
        $groups = ListItem::query()
            ->where('list', ListName::VehicleGroups)
            ->when($filters->group !== null, fn (Builder $query) => $query->where('id', $filters->group->id))
            ->orderBy('name')
            ->get();

        return [
            'period' => $filters->period->payload(),
            'previous_period' => $filters->period->previous()->payload(),
            'filters' => $filters->payload(),
            'groups' => $groups->map(function (ListItem $group) use ($filters): array {
                $slice = new ReportFilters($filters->period, $filters->vehicle, $group, $filters->driver);

                return [
                    'id' => $group->ulid,
                    'name' => $group->name,
                    'current' => $this->figures($slice),
                    'previous' => $this->figures($slice->forPeriod($filters->period->previous())),
                ];
            })->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function drivers(ReportFilters $filters): array
    {
        $drivers = Driver::query()
            ->when($filters->driver !== null, fn (Builder $query) => $query->where('id', $filters->driver->id))
            ->orderBy('name')
            ->get();

        return [
            'period' => $filters->period->payload(),
            'previous_period' => $filters->period->previous()->payload(),
            'filters' => $filters->payload(),
            'drivers' => $drivers->map(function (Driver $driver) use ($filters): array {
                $slice = new ReportFilters($filters->period, $filters->vehicle, $filters->group, $driver);
                $currentTrips = $this->mainTrips($slice);
                $previousTrips = $this->mainTrips($slice->forPeriod($filters->period->previous()));

                return [
                    'id' => $driver->ulid,
                    'name' => $driver->name,
                    'current' => [
                        'trip_count' => $currentTrips->count(),
                        'kilometres' => $this->kilometres($currentTrips),
                    ],
                    'previous' => [
                        'trip_count' => $previousTrips->count(),
                        'kilometres' => $this->kilometres($previousTrips),
                    ],
                    'entries' => [
                        'trips' => $currentTrips->map(fn (Trip $trip): array => $this->tripEntry($trip))->values(),
                        'incidents' => $this->incidents($slice, false)->map(fn (Incident $incident): array => $this->incidentEntry($incident))->values(),
                    ],
                    'separate' => [
                        'cancelled_trips' => $this->cancelledTrips($slice)->map(fn (Trip $trip): array => $this->tripEntry($trip))->values(),
                        'cancelled_incidents' => $this->incidents($slice, true)->map(fn (Incident $incident): array => $this->incidentEntry($incident))->values(),
                    ],
                ];
            })->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function expenses(ReportFilters $filters): array
    {
        $current = $this->mainExpenses($filters);
        $previous = $this->mainExpenses($filters->forPeriod($filters->period->previous()));

        return [
            'period' => $filters->period->payload(),
            'previous_period' => $filters->period->previous()->payload(),
            'filters' => $filters->payload(),
            'current' => $this->expenseTotals($current),
            'previous' => $this->expenseTotals($previous),
            'categories' => $this->categoryTotals($current),
            'previous_categories' => $this->categoryTotals($previous),
            'entries' => [
                'expenses' => $current->map(fn (Expense $expense): array => $this->expenseEntry($expense))->values(),
            ],
            'missing_invoices' => $current
                ->filter(fn (Expense $expense): bool => $expense->invoice_id === null)
                ->map(fn (Expense $expense): array => $this->expenseEntry($expense))
                ->values(),
            'separate' => $this->separate($filters),
        ];
    }

    /**
     * @param  callable(ReportFilters): array<string, mixed>  $builder
     * @return array<string, mixed>
     */
    private function withComparison(ReportFilters $filters, callable $builder): array
    {
        return [
            'period' => $filters->period->payload(),
            'previous_period' => $filters->period->previous()->payload(),
            'filters' => $filters->payload(),
            ...$builder($filters),
            'previous' => $this->figures($filters->forPeriod($filters->period->previous())),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(ReportFilters $filters): array
    {
        $trips = $this->mainTrips($filters);
        $fuel = $this->mainFuel($filters);
        $expenses = $this->mainExpenses($filters);

        return [
            'current' => $this->figuresFrom($trips, $fuel, $expenses),
            'entries' => [
                'trips' => $trips->map(fn (Trip $trip): array => $this->tripEntry($trip))->values(),
                'fuel' => $fuel->map(fn (FuelRecord $record): array => $this->fuelEntry($record))->values(),
                'expenses' => $expenses->map(fn (Expense $expense): array => $this->expenseEntry($expense))->values(),
            ],
            'missing_invoices' => $expenses
                ->filter(fn (Expense $expense): bool => $expense->invoice_id === null)
                ->map(fn (Expense $expense): array => $this->expenseEntry($expense))
                ->values(),
            'separate' => $this->separate($filters),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function figures(ReportFilters $filters): array
    {
        return $this->figuresFrom(
            $this->mainTrips($filters),
            $this->mainFuel($filters),
            $this->mainExpenses($filters),
        );
    }

    /**
     * @param  Collection<int, Trip>  $trips
     * @param  Collection<int, FuelRecord>  $fuel
     * @param  Collection<int, Expense>  $expenses
     * @return array<string, mixed>
     */
    private function figuresFrom(Collection $trips, Collection $fuel, Collection $expenses): array
    {
        $litres = (int) $fuel->sum('litres_hundredths');
        $fillCost = (int) $fuel->sum('cost_cents');
        $fuelExpense = (int) $expenses
            ->filter(fn (Expense $expense): bool => $expense->fuel_record_id !== null)
            ->sum('amount_cents');
        $withInvoice = (int) $expenses->filter(fn (Expense $expense): bool => $expense->invoice_id !== null)->sum('amount_cents');
        $withoutInvoice = (int) $expenses->filter(fn (Expense $expense): bool => $expense->invoice_id === null)->sum('amount_cents');

        return [
            'trip_count' => $trips->count(),
            'kilometres' => $this->kilometres($trips),
            'fuel_litres_hundredths' => $litres,
            'fuel_litres' => FuelLitres::format($litres),
            'fuel_fill_cost_cents' => $fillCost,
            'fuel_expense_cents' => $fuelExpense,
            'fuel_price_per_litre_cents' => FuelPrice::centsPerLitre($fillCost, $litres),
            'expense_with_invoice_cents' => $withInvoice,
            'expense_without_invoice_cents' => $withoutInvoice,
            'expense_invoice_difference_cents' => $withInvoice - $withoutInvoice,
            'expense_total_cents' => $withInvoice + $withoutInvoice,
        ];
    }

    /**
     * @param  Collection<int, Expense>  $expenses
     * @return array<string, int>
     */
    private function expenseTotals(Collection $expenses): array
    {
        $withInvoice = (int) $expenses->filter(fn (Expense $expense): bool => $expense->invoice_id !== null)->sum('amount_cents');
        $withoutInvoice = (int) $expenses->filter(fn (Expense $expense): bool => $expense->invoice_id === null)->sum('amount_cents');

        return [
            'expense_with_invoice_cents' => $withInvoice,
            'expense_without_invoice_cents' => $withoutInvoice,
            'expense_invoice_difference_cents' => $withInvoice - $withoutInvoice,
            'expense_total_cents' => $withInvoice + $withoutInvoice,
        ];
    }

    /**
     * @param  Collection<int, Expense>  $expenses
     * @return list<array<string, mixed>>
     */
    private function categoryTotals(Collection $expenses): array
    {
        return $expenses
            ->groupBy('category_id')
            ->map(function (Collection $rows): array {
                /** @var Expense $first */
                $first = $rows->first();

                return [
                    'id' => $first->category->ulid,
                    'name' => $first->category->name,
                    ...$this->expenseTotals($rows),
                ];
            })
            ->sortBy('name')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function separate(ReportFilters $filters): array
    {
        return [
            'cancelled_trips' => $this->cancelledTrips($filters)->map(fn (Trip $trip): array => $this->tripEntry($trip))->values(),
            'cancelled_fuel' => $this->cancelledFuel($filters)->map(fn (FuelRecord $record): array => $this->fuelEntry($record))->values(),
            'cancelled_expenses' => $this->cancelledExpenses($filters)->map(fn (Expense $expense): array => $this->expenseEntry($expense))->values(),
            'unreviewed_expenses' => $this->unreviewedExpenses($filters)->map(fn (Expense $expense): array => $this->expenseEntry($expense))->values(),
        ];
    }

    /** @return Collection<int, Trip> */
    private function mainTrips(ReportFilters $filters): Collection
    {
        return $this->tripsQuery($filters)->whereNull('cancelled_at')->orderBy('trip_date')->orderBy('id')->get();
    }

    /** @return Collection<int, Trip> */
    private function cancelledTrips(ReportFilters $filters): Collection
    {
        return $this->tripsQuery($filters)->whereNotNull('cancelled_at')->orderBy('trip_date')->orderBy('id')->get();
    }

    /** @return Collection<int, FuelRecord> */
    private function mainFuel(ReportFilters $filters): Collection
    {
        return $this->fuelQuery($filters)->whereNull('cancelled_at')->with(['vehicle', 'expense'])->orderBy('fuel_date')->orderBy('id')->get();
    }

    /** @return Collection<int, FuelRecord> */
    private function cancelledFuel(ReportFilters $filters): Collection
    {
        return $this->fuelQuery($filters)->whereNotNull('cancelled_at')->with(['vehicle', 'expense'])->orderBy('fuel_date')->orderBy('id')->get();
    }

    /** @return Collection<int, Expense> */
    private function mainExpenses(ReportFilters $filters): Collection
    {
        return $this->expensesQuery($filters)
            ->whereNull('cancelled_at')
            ->with(['vehicle', 'category', 'invoice'])
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get()
            ->filter(fn (Expense $expense): bool => $expense->isFullyReviewed())
            ->values();
    }

    /** @return Collection<int, Expense> */
    private function cancelledExpenses(ReportFilters $filters): Collection
    {
        return $this->expensesQuery($filters)
            ->whereNotNull('cancelled_at')
            ->with(['vehicle', 'category', 'invoice'])
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, Expense> */
    private function unreviewedExpenses(ReportFilters $filters): Collection
    {
        return $this->expensesQuery($filters)
            ->whereNull('cancelled_at')
            ->with(['vehicle', 'category', 'invoice'])
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get()
            ->filter(fn (Expense $expense): bool => $expense->isUnreviewed())
            ->values();
    }

    /** @return Builder<Trip> */
    private function tripsQuery(ReportFilters $filters): Builder
    {
        return Trip::query()
            ->with(['vehicle', 'driver'])
            ->whereBetween('trip_date', [$filters->period->from->toDateString(), $filters->period->to->toDateString()])
            ->when($filters->driver !== null, fn (Builder $query) => $query->where('driver_id', $filters->driver->id))
            ->when($filters->vehicle !== null, fn (Builder $query) => $query->where('vehicle_id', $filters->vehicle->id))
            ->when($filters->group !== null, fn (Builder $query) => $query->whereHas(
                'vehicle',
                fn (Builder $vehicle) => $vehicle->where('vehicle_group_id', $filters->group->id),
            ));
    }

    /** @return Builder<FuelRecord> */
    private function fuelQuery(ReportFilters $filters): Builder
    {
        return FuelRecord::query()
            ->whereBetween('fuel_date', [$filters->period->from->toDateString(), $filters->period->to->toDateString()])
            ->when($filters->vehicle !== null, fn (Builder $query) => $query->where('vehicle_id', $filters->vehicle->id))
            ->when($filters->group !== null, fn (Builder $query) => $query->whereHas(
                'vehicle',
                fn (Builder $vehicle) => $vehicle->where('vehicle_group_id', $filters->group->id),
            ));
    }

    /** @return Builder<Expense> */
    private function expensesQuery(ReportFilters $filters): Builder
    {
        return Expense::query()
            ->whereBetween('expense_date', [$filters->period->from->toDateString(), $filters->period->to->toDateString()])
            ->when($filters->vehicle !== null, fn (Builder $query) => $query->where('vehicle_id', $filters->vehicle->id))
            ->when($filters->group !== null, fn (Builder $query) => $query->whereHas(
                'vehicle',
                fn (Builder $vehicle) => $vehicle->where('vehicle_group_id', $filters->group->id),
            ));
    }

    /** @return Builder<Vehicle> */
    private function vehiclesQuery(ReportFilters $filters): Builder
    {
        return Vehicle::query()
            ->with('vehicleGroup')
            ->when($filters->vehicle !== null, fn (Builder $query) => $query->where('id', $filters->vehicle->id))
            ->when($filters->group !== null, fn (Builder $query) => $query->where('vehicle_group_id', $filters->group->id));
    }

    /** @param  Collection<int, Trip>  $trips */
    private function kilometres(Collection $trips): int
    {
        return (int) $trips->sum(fn (Trip $trip): int => $trip->end_mileage - $trip->start_mileage);
    }

    /**
     * @return Collection<int, Incident>
     */
    private function incidents(ReportFilters $filters, bool $cancelled): Collection
    {
        return Incident::query()
            ->with(['vehicle', 'driver', 'fine', 'claim'])
            ->whereDate('incident_date', '>=', $filters->period->from)
            ->whereDate('incident_date', '<=', $filters->period->to)
            ->when($cancelled, fn (Builder $query) => $query->whereNotNull('cancelled_at'), fn (Builder $query) => $query->whereNull('cancelled_at'))
            ->when($filters->driver !== null, fn (Builder $query) => $query->where('driver_id', $filters->driver->id))
            ->when($filters->vehicle !== null, fn (Builder $query) => $query->where('vehicle_id', $filters->vehicle->id))
            ->when($filters->group !== null, fn (Builder $query) => $query->whereHas('vehicle', fn (Builder $vehicle) => $vehicle->where('vehicle_group_id', $filters->group->id)))
            ->orderBy('incident_date')
            ->orderBy('id')
            ->get();
    }

    /** @return array<string, mixed> */
    private function incidentEntry(Incident $incident): array
    {
        return [
            'id' => $incident->ulid,
            'date' => $incident->incident_date->toDateString(),
            'vehicle' => $incident->vehicle->ulid,
            'driver' => $incident->driver->ulid,
            'place' => $incident->place,
            'description' => $incident->description,
            'fine_status' => $incident->fine?->status->value,
            'fine_amount' => $incident->fine?->amount_cents,
            'claim_status' => $incident->claim?->status->value,
            'cancelled' => $incident->isCancelled(),
        ];
    }

    /** @return array<string, mixed> */
    private function tripEntry(Trip $trip): array
    {
        return [
            'id' => $trip->ulid,
            'date' => $trip->trip_date->toDateString(),
            'vehicle' => $trip->vehicle->ulid,
            'driver' => $trip->driver->ulid,
            'kilometres' => $trip->end_mileage - $trip->start_mileage,
            'cancelled' => $trip->isCancelled(),
        ];
    }

    /** @return array<string, mixed> */
    private function fuelEntry(FuelRecord $record): array
    {
        return [
            'id' => $record->ulid,
            'date' => $record->fuel_date->toDateString(),
            'vehicle' => $record->vehicle->ulid,
            'litres' => FuelLitres::format($record->litres_hundredths),
            'fill_cost_cents' => $record->cost_cents,
            'price_per_litre_cents' => FuelPrice::centsPerLitre($record->cost_cents, $record->litres_hundredths),
            'expense_id' => $record->expense?->ulid,
            'expense_amount_cents' => $record->expense?->amount_cents,
            'cancelled' => $record->isCancelled(),
        ];
    }

    /** @return array<string, mixed> */
    private function expenseEntry(Expense $expense): array
    {
        return [
            'id' => $expense->ulid,
            'date' => $expense->expense_date->toDateString(),
            'vehicle' => $expense->vehicle->ulid,
            'category' => $expense->category->name,
            'amount_cents' => $expense->amount_cents,
            'invoice' => $expense->invoice?->ulid,
            'invoice_missing' => $expense->invoice_id === null,
            'reviewed' => $expense->isFullyReviewed(),
            'cancelled' => $expense->isCancelled(),
        ];
    }
}

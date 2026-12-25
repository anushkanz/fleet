<?php

namespace App\Modules\Reports\Support;

use App\Modules\Expenses\Models\Invoice;
use App\Modules\Reports\Models\ReportExport;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Collection;

class ReportExportBuilder
{
    /** @var array<string, string> */
    private array $invoiceNumbers = [];

    public function __construct(
        private readonly ReportFigures $figures,
        private readonly ControlReports $control,
    ) {}

    /**
     * @return array{filename: string, mime: string, contents: string, sheets: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, charts: list<array{label: string, current: int, previous: int}>}
     */
    public function build(ReportExport $export): array
    {
        $this->invoiceNumbers = Invoice::query()
            ->get(['ulid', 'invoice_number'])
            ->mapWithKeys(fn (Invoice $invoice): array => [(string) $invoice->ulid => $invoice->invoice_number])
            ->all();

        $lookups = $this->figures->lookups();
        $filters = ReportFilters::fromInput([
            'from' => $export->from_date->toDateString(),
            'to' => $export->to_date->toDateString(),
            'vehicle' => $export->vehicle,
            'group' => $export->vehicle_group,
            'driver' => $export->driver,
        ]);

        [$title, $sheets, $charts] = match ($export->report) {
            'fleet' => $this->summaryExport('Fleet summary', $this->figures->fleet($filters), $lookups),
            'vehicles' => $this->vehiclesExport($this->figures->vehicles($filters), $this->figures->fleet($filters), $lookups),
            'vehicle' => $this->vehicleExport($filters, $export->vehicle, $lookups),
            'groups' => $this->groupsExport($this->figures->groups($filters), $this->figures->fleet($filters), $lookups),
            'drivers' => $this->driversExport($this->figures->drivers($filters), $lookups),
            'expenses' => $this->expensesExport($this->figures->expenses($filters), $lookups),
            'fuel' => $this->fuelExport($this->control->fuel($filters)),
            'renewals' => $this->renewalsExport($this->control->renewals($filters)),
            'use' => $this->useExport($this->control->use($filters)),
            default => throw new \InvalidArgumentException('That report cannot be exported.'),
        };

        if ($export->include_charts) {
            $sheets[] = [
                'name' => 'Charts',
                'headers' => ['Figure', 'This period', 'Previous period'],
                'rows' => array_map(
                    fn (array $chart): array => [$chart['label'], (string) $chart['current'], (string) $chart['previous']],
                    $charts,
                ),
            ];
        }

        $stamp = $export->from_date->toDateString().'-'.$export->to_date->toDateString();
        if ($export->format === 'xlsx') {
            return [
                'filename' => $export->report.'-'.$stamp.'.xlsx',
                'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'contents' => ReportWorkbook::xlsx($sheets),
                'sheets' => $sheets,
                'charts' => $charts,
            ];
        }

        return [
            'filename' => $export->report.'-'.$stamp.'.pdf',
            'mime' => 'application/pdf',
            'contents' => ReportPdf::render($title, $sheets, $export->include_charts ? $charts : []),
            'sheets' => $sheets,
            'charts' => $charts,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function summaryExport(string $title, array $report, array $lookups): array
    {
        return [
            $title,
            [
                $this->periodSheet($report),
                $this->summaryFiguresSheet($this->row($report['current']), $this->row($report['previous'])),
                ...$this->summaryEntrySheets($report, $lookups),
            ],
            $this->summaryCharts($this->row($report['current']), $this->row($report['previous'])),
        ];
    }

    /**
     * @param  array<string, mixed>  $vehicles
     * @param  array<string, mixed>  $fleet
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function vehiclesExport(array $vehicles, array $fleet, array $lookups): array
    {
        $rows = [];
        $charts = [];
        foreach ($this->items($vehicles['vehicles']) as $vehicle) {
            $current = $this->row($vehicle['current']);
            $previous = $this->row($vehicle['previous']);
            $group = $this->row($vehicle['group']);
            $rows[] = [
                (string) $vehicle['registration_number'],
                (string) ($group['name'] ?? ''),
                ...$this->figureValues($current),
                ...$this->figureValues($previous),
            ];
            $charts[] = [
                'label' => (string) $vehicle['registration_number'].' expense total',
                'current' => (int) $current['expense_total_cents'],
                'previous' => (int) $previous['expense_total_cents'],
            ];
        }

        return [
            'Vehicle reports',
            [
                $this->periodSheet($vehicles),
                [
                    'name' => 'Figures',
                    'headers' => ['Vehicle', 'Group', ...$this->figureHeaders('This'), ...$this->figureHeaders('Previous')],
                    'rows' => $rows,
                ],
                ...$this->summaryEntrySheets($fleet, $lookups),
            ],
            $charts,
        ];
    }

    /**
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function vehicleExport(ReportFilters $filters, ?string $vehicleId, array $lookups): array
    {
        $vehicle = Vehicle::query()->where('ulid', $vehicleId)->firstOrFail();
        [$title, $sheets, $charts] = $this->summaryExport(
            'Vehicle '.$vehicle->registration_number,
            $this->figures->vehicle($filters, $vehicle),
            $lookups,
        );

        return [$title, $sheets, $charts];
    }

    /**
     * @param  array<string, mixed>  $groups
     * @param  array<string, mixed>  $fleet
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function groupsExport(array $groups, array $fleet, array $lookups): array
    {
        $rows = [];
        $charts = [];
        foreach ($this->items($groups['groups']) as $group) {
            $current = $this->row($group['current']);
            $previous = $this->row($group['previous']);
            $rows[] = [
                (string) $group['name'],
                ...$this->figureValues($current),
                ...$this->figureValues($previous),
            ];
            $charts[] = [
                'label' => (string) $group['name'].' expense total',
                'current' => (int) $current['expense_total_cents'],
                'previous' => (int) $previous['expense_total_cents'],
            ];
        }

        return [
            'Group reports',
            [
                $this->periodSheet($groups),
                [
                    'name' => 'Figures',
                    'headers' => ['Group', ...$this->figureHeaders('This'), ...$this->figureHeaders('Previous')],
                    'rows' => $rows,
                ],
                ...$this->summaryEntrySheets($fleet, $lookups),
            ],
            $charts,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function driversExport(array $report, array $lookups): array
    {
        $rows = [];
        $trips = [];
        $cancelled = [];
        $incidents = [];
        $cancelledIncidents = [];
        $charts = [];
        foreach ($this->items($report['drivers']) as $driver) {
            $current = $this->row($driver['current']);
            $previous = $this->row($driver['previous']);
            $entries = $this->row($driver['entries']);
            $separate = $this->row($driver['separate']);
            $rows[] = [
                (string) $driver['name'],
                (string) $current['trip_count'],
                (string) $current['kilometres'],
                (string) $previous['trip_count'],
                (string) $previous['kilometres'],
            ];
            foreach ($this->items($entries['trips'] ?? []) as $trip) {
                $trips[] = $this->tripRow($trip, $lookups);
            }
            foreach ($this->items($separate['cancelled_trips'] ?? []) as $trip) {
                $cancelled[] = $this->tripRow($trip, $lookups);
            }
            foreach ($this->items($entries['incidents'] ?? []) as $incident) {
                $incidents[] = $this->incidentRow($incident, $lookups);
            }
            foreach ($this->items($separate['cancelled_incidents'] ?? []) as $incident) {
                $cancelledIncidents[] = $this->incidentRow($incident, $lookups);
            }
            $charts[] = [
                'label' => (string) $driver['name'].' trips',
                'current' => (int) $current['trip_count'],
                'previous' => (int) $previous['trip_count'],
            ];
        }

        return [
            'Driver reports',
            [
                $this->periodSheet($report),
                [
                    'name' => 'Figures',
                    'headers' => ['Driver', 'This trips', 'This kilometres', 'Previous trips', 'Previous kilometres'],
                    'rows' => $rows,
                ],
                ['name' => 'Trips', 'headers' => $this->tripHeaders(), 'rows' => $trips],
                ['name' => 'Cancelled trips', 'headers' => $this->tripHeaders(), 'rows' => $cancelled],
                ['name' => 'Incidents', 'headers' => $this->incidentHeaders(), 'rows' => $incidents],
                ['name' => 'Cancelled incidents', 'headers' => $this->incidentHeaders(), 'rows' => $cancelledIncidents],
            ],
            $charts,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function expensesExport(array $report, array $lookups): array
    {
        $currentTotals = $this->row($report['current']);
        $previousTotals = $this->row($report['previous']);
        $categoryRows = [];
        $charts = [
            ['label' => 'Expense total', 'current' => (int) $currentTotals['expense_total_cents'], 'previous' => (int) $previousTotals['expense_total_cents']],
            ['label' => 'With invoice', 'current' => (int) $currentTotals['expense_with_invoice_cents'], 'previous' => (int) $previousTotals['expense_with_invoice_cents']],
            ['label' => 'Without invoice', 'current' => (int) $currentTotals['expense_without_invoice_cents'], 'previous' => (int) $previousTotals['expense_without_invoice_cents']],
        ];
        $previousCategories = $this->items($report['previous_categories']);
        foreach ($this->items($report['categories']) as $category) {
            $previous = collect($previousCategories)->firstWhere('id', $category['id']);
            $categoryRows[] = [
                (string) $category['name'],
                $this->money((int) $category['expense_with_invoice_cents']),
                $this->money((int) $category['expense_without_invoice_cents']),
                $this->money((int) $category['expense_invoice_difference_cents']),
                $this->money((int) $category['expense_total_cents']),
            ];
            $charts[] = [
                'label' => (string) $category['name'],
                'current' => (int) $category['expense_total_cents'],
                'previous' => (int) (is_array($previous) ? ($previous['expense_total_cents'] ?? 0) : 0),
            ];
        }
        $entries = $this->row($report['entries']);
        $separate = $this->row($report['separate']);

        return [
            'Expense reports',
            [
                $this->periodSheet($report),
                [
                    'name' => 'Figures',
                    'headers' => ['Figure', 'This period LKR', 'Previous period LKR'],
                    'rows' => [
                        ['Expenses with invoice', $this->money((int) $currentTotals['expense_with_invoice_cents']), $this->money((int) $previousTotals['expense_with_invoice_cents'])],
                        ['Expenses without invoice', $this->money((int) $currentTotals['expense_without_invoice_cents']), $this->money((int) $previousTotals['expense_without_invoice_cents'])],
                        ['Invoice difference', $this->money((int) $currentTotals['expense_invoice_difference_cents']), $this->money((int) $previousTotals['expense_invoice_difference_cents'])],
                        ['Expense total', $this->money((int) $currentTotals['expense_total_cents']), $this->money((int) $previousTotals['expense_total_cents'])],
                    ],
                ],
                [
                    'name' => 'Categories',
                    'headers' => ['Category', 'With invoice LKR', 'Without invoice LKR', 'Difference LKR', 'Total LKR'],
                    'rows' => $categoryRows,
                ],
                ['name' => 'Expenses', 'headers' => $this->expenseHeaders(), 'rows' => $this->expenseRows($this->items($entries['expenses'] ?? []), $lookups)],
                ['name' => 'Missing invoices', 'headers' => $this->expenseHeaders(), 'rows' => $this->expenseRows($this->items($report['missing_invoices']), $lookups)],
                ['name' => 'Cancelled expenses', 'headers' => $this->expenseHeaders(), 'rows' => $this->expenseRows($this->items($separate['cancelled_expenses'] ?? []), $lookups)],
                ['name' => 'Unreviewed expenses', 'headers' => $this->expenseHeaders(), 'rows' => $this->expenseRows($this->items($separate['unreviewed_expenses'] ?? []), $lookups)],
            ],
            $charts,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function fuelExport(array $report): array
    {
        $current = $this->row($report['current']);
        $previous = $this->row($report['previous']);
        $separate = $this->row($report['separate']);
        $rows = [];
        foreach ($this->items($report['fills']) as $fill) {
            $rows[] = [
                (string) $fill['date'],
                (string) $fill['registration_number'],
                (string) $fill['litres'],
                (string) ($fill['km_per_litre'] ?? ''),
            ];
        }
        $cancelled = [];
        foreach ($this->items($separate['cancelled_fills'] ?? []) as $fill) {
            $cancelled[] = [
                (string) $fill['date'],
                (string) $fill['registration_number'],
                (string) $fill['litres'],
            ];
        }

        return [
            'Fuel use report',
            [
                $this->periodSheet($report),
                [
                    'name' => 'Figures',
                    'headers' => ['Figure', 'This period', 'Previous period'],
                    'rows' => [['Unusual fills', (string) $current['unusual_count'], (string) $previous['unusual_count']]],
                ],
                ['name' => 'Unusual fills', 'headers' => ['Date', 'Vehicle', 'Litres', 'Km per litre'], 'rows' => $rows],
                ['name' => 'Cancelled fills', 'headers' => ['Date', 'Vehicle', 'Litres'], 'rows' => $cancelled],
            ],
            [['label' => 'Unusual fills', 'current' => (int) $current['unusual_count'], 'previous' => (int) $previous['unusual_count']]],
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function renewalsExport(array $report): array
    {
        $current = $this->row($report['current']);
        $rows = [];
        foreach ($this->items($report['documents']) as $document) {
            $rows[] = [
                (string) $document['registration_number'],
                (string) $document['type'],
                (string) $document['number'],
                (string) $document['expires_on'],
                (string) $document['expiry_status'],
            ];
        }

        return [
            'Renewals due',
            [
                [
                    'name' => 'As of',
                    'headers' => ['Item', 'Value'],
                    'rows' => [['As of', (string) $report['as_of']]],
                ],
                [
                    'name' => 'Figures',
                    'headers' => ['Window', 'Count'],
                    'rows' => [
                        ['7 days', (string) $current['expiring_7']],
                        ['14 days', (string) $current['expiring_14']],
                        ['30 days', (string) $current['expiring_30']],
                        ['Due', (string) $current['due_count']],
                    ],
                ],
                ['name' => 'Documents', 'headers' => ['Vehicle', 'Type', 'Number', 'Expires', 'Status'], 'rows' => $rows],
            ],
            [
                ['label' => 'Due in 7 days', 'current' => (int) $current['expiring_7'], 'previous' => 0],
                ['label' => 'Due in 14 days', 'current' => (int) $current['expiring_14'], 'previous' => 0],
                ['label' => 'Due in 30 days', 'current' => (int) $current['expiring_30'], 'previous' => 0],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{0: string, 1: list<array{name: string, headers: list<string>, rows: list<list<string>>}>, 2: list<array{label: string, current: int, previous: int}>}
     */
    private function useExport(array $report): array
    {
        $current = $this->row($report['current']);
        $previous = $this->row($report['previous']);
        $rows = [];
        foreach ($this->items($report['vehicles']) as $vehicle) {
            $rows[] = [
                (string) $vehicle['registration_number'],
                (string) $vehicle['used_days'],
                (string) $vehicle['idle_days'],
                (string) $vehicle['under_repair_days'],
            ];
        }

        return [
            'Vehicle use report',
            [
                $this->periodSheet($report),
                [
                    'name' => 'Figures',
                    'headers' => ['Figure', 'This period', 'Previous period'],
                    'rows' => [
                        ['Used days', (string) $current['used_days'], (string) $previous['used_days']],
                        ['Idle days', (string) $current['idle_days'], (string) $previous['idle_days']],
                        ['Under repair days', (string) $current['under_repair_days'], (string) $previous['under_repair_days']],
                    ],
                ],
                ['name' => 'Vehicles', 'headers' => ['Vehicle', 'Used days', 'Idle days', 'Under repair days'], 'rows' => $rows],
            ],
            [
                ['label' => 'Used days', 'current' => (int) $current['used_days'], 'previous' => (int) $previous['used_days']],
                ['label' => 'Idle days', 'current' => (int) $current['idle_days'], 'previous' => (int) $previous['idle_days']],
                ['label' => 'Under repair days', 'current' => (int) $current['under_repair_days'], 'previous' => (int) $previous['under_repair_days']],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{name: string, headers: list<string>, rows: list<list<string>>}
     */
    private function periodSheet(array $report): array
    {
        $period = $this->row($report['period']);
        $previous = $this->row($report['previous_period']);

        return [
            'name' => 'Period',
            'headers' => ['Item', 'Value'],
            'rows' => [
                ['From', (string) $period['from']],
                ['To', (string) $period['to']],
                ['Previous from', (string) $previous['from']],
                ['Previous to', (string) $previous['to']],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $previous
     * @return array{name: string, headers: list<string>, rows: list<list<string>>}
     */
    private function summaryFiguresSheet(array $current, array $previous): array
    {
        $rows = [];
        foreach ($this->figureLabels() as $key => $label) {
            $rows[] = [$label, $this->figureValue($current, $key), $this->figureValue($previous, $key)];
        }

        return [
            'name' => 'Figures',
            'headers' => ['Figure', 'This period', 'Previous period'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return list<array{name: string, headers: list<string>, rows: list<list<string>>}>
     */
    private function summaryEntrySheets(array $report, array $lookups): array
    {
        $entries = $this->row($report['entries']);
        $separate = $this->row($report['separate']);

        return [
            ['name' => 'Trips', 'headers' => $this->tripHeaders(), 'rows' => array_map(fn (array $trip): array => $this->tripRow($trip, $lookups), $this->items($entries['trips'] ?? []))],
            ['name' => 'Fuel', 'headers' => $this->fuelHeaders(), 'rows' => array_map(fn (array $fill): array => $this->fuelRow($fill, $lookups), $this->items($entries['fuel'] ?? []))],
            ['name' => 'Expenses', 'headers' => $this->expenseHeaders(), 'rows' => $this->expenseRows($this->items($entries['expenses'] ?? []), $lookups)],
            ['name' => 'Missing invoices', 'headers' => $this->expenseHeaders(), 'rows' => $this->expenseRows($this->items($report['missing_invoices'] ?? []), $lookups)],
            ['name' => 'Cancelled trips', 'headers' => $this->tripHeaders(), 'rows' => array_map(fn (array $trip): array => $this->tripRow($trip, $lookups), $this->items($separate['cancelled_trips'] ?? []))],
            ['name' => 'Cancelled fuel', 'headers' => $this->fuelHeaders(), 'rows' => array_map(fn (array $fill): array => $this->fuelRow($fill, $lookups), $this->items($separate['cancelled_fuel'] ?? []))],
            ['name' => 'Cancelled expenses', 'headers' => $this->expenseHeaders(), 'rows' => $this->expenseRows($this->items($separate['cancelled_expenses'] ?? []), $lookups)],
            ['name' => 'Unreviewed expenses', 'headers' => $this->expenseHeaders(), 'rows' => $this->expenseRows($this->items($separate['unreviewed_expenses'] ?? []), $lookups)],
        ];
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $previous
     * @return list<array{label: string, current: int, previous: int}>
     */
    private function summaryCharts(array $current, array $previous): array
    {
        return [
            ['label' => 'Trips', 'current' => (int) $current['trip_count'], 'previous' => (int) $previous['trip_count']],
            ['label' => 'Kilometres', 'current' => (int) $current['kilometres'], 'previous' => (int) $previous['kilometres']],
            ['label' => 'Fuel litres hundredths', 'current' => (int) $current['fuel_litres_hundredths'], 'previous' => (int) $previous['fuel_litres_hundredths']],
            ['label' => 'Fuel fill cost cents', 'current' => (int) $current['fuel_fill_cost_cents'], 'previous' => (int) $previous['fuel_fill_cost_cents']],
            ['label' => 'Fuel expense cents', 'current' => (int) $current['fuel_expense_cents'], 'previous' => (int) $previous['fuel_expense_cents']],
            ['label' => 'Fuel price per litre cents', 'current' => (int) ($current['fuel_price_per_litre_cents'] ?? 0), 'previous' => (int) ($previous['fuel_price_per_litre_cents'] ?? 0)],
            ['label' => 'Expense total cents', 'current' => (int) $current['expense_total_cents'], 'previous' => (int) $previous['expense_total_cents']],
        ];
    }

    /** @return array<string, string> */
    private function figureLabels(): array
    {
        return [
            'trip_count' => 'Trips',
            'kilometres' => 'Kilometres',
            'fuel_litres' => 'Fuel litres',
            'fuel_fill_cost_cents' => 'Fuel fill cost LKR',
            'fuel_expense_cents' => 'Fuel expense LKR',
            'fuel_price_per_litre_cents' => 'Fuel price per litre LKR',
            'expense_with_invoice_cents' => 'Expenses with invoice LKR',
            'expense_without_invoice_cents' => 'Expenses without invoice LKR',
            'expense_invoice_difference_cents' => 'Invoice difference LKR',
            'expense_total_cents' => 'Expense total LKR',
        ];
    }

    /** @return list<string> */
    private function figureHeaders(string $prefix): array
    {
        return array_map(fn (string $label): string => $prefix.' '.$label, array_values($this->figureLabels()));
    }

    /**
     * @param  array<string, mixed>  $figures
     * @return list<string>
     */
    private function figureValues(array $figures): array
    {
        $values = [];
        foreach (array_keys($this->figureLabels()) as $key) {
            $values[] = $this->figureValue($figures, $key);
        }

        return $values;
    }

    /** @param  array<string, mixed>  $figures */
    private function figureValue(array $figures, string $key): string
    {
        $value = $figures[$key] ?? null;
        if ($value === null) {
            return '';
        }
        if (str_ends_with($key, '_cents')) {
            return $this->money((int) $value);
        }

        return (string) $value;
    }

    /** @return list<string> */
    private function tripHeaders(): array
    {
        return ['Date', 'Vehicle', 'Driver', 'Kilometres', 'Cancelled'];
    }

    /**
     * @param  array<string, mixed>  $trip
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return list<string>
     */
    private function tripRow(array $trip, array $lookups): array
    {
        return [
            (string) $trip['date'],
            $this->vehicleName($lookups, (string) $trip['vehicle']),
            $this->driverName($lookups, (string) $trip['driver']),
            (string) $trip['kilometres'],
            $trip['cancelled'] ? 'Yes' : 'No',
        ];
    }

    /** @return list<string> */
    private function incidentHeaders(): array
    {
        return ['Date', 'Vehicle', 'Driver', 'Place', 'Description', 'Fine status', 'Fine amount LKR', 'Claim status', 'Cancelled'];
    }

    /**
     * @param  array<string, mixed>  $incident
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return list<string>
     */
    private function incidentRow(array $incident, array $lookups): array
    {
        $amount = $incident['fine_amount'] ?? null;

        return [
            (string) $incident['date'],
            $this->vehicleName($lookups, (string) $incident['vehicle']),
            $this->driverName($lookups, (string) $incident['driver']),
            (string) $incident['place'],
            (string) $incident['description'],
            (string) ($incident['fine_status'] ?? ''),
            $amount === null ? '' : number_format(((int) $amount) / 100, 2, '.', ''),
            (string) ($incident['claim_status'] ?? ''),
            $incident['cancelled'] ? 'Yes' : 'No',
        ];
    }

    /** @return list<string> */
    private function fuelHeaders(): array
    {
        return ['Date', 'Vehicle', 'Litres', 'Fill cost LKR', 'Price per litre LKR', 'Expense LKR', 'Cancelled'];
    }

    /**
     * @param  array<string, mixed>  $fill
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return list<string>
     */
    private function fuelRow(array $fill, array $lookups): array
    {
        return [
            (string) $fill['date'],
            $this->vehicleName($lookups, (string) $fill['vehicle']),
            (string) $fill['litres'],
            $this->money((int) $fill['fill_cost_cents']),
            $fill['price_per_litre_cents'] === null ? '' : $this->money((int) $fill['price_per_litre_cents']),
            $fill['expense_amount_cents'] === null ? '' : $this->money((int) $fill['expense_amount_cents']),
            $fill['cancelled'] ? 'Yes' : 'No',
        ];
    }

    /** @return list<string> */
    private function expenseHeaders(): array
    {
        return ['Date', 'Vehicle', 'Category', 'Amount LKR', 'Invoice', 'Invoice missing', 'Reviewed', 'Cancelled'];
    }

    /**
     * @param  list<array<string, mixed>>  $expenses
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     * @return list<list<string>>
     */
    private function expenseRows(array $expenses, array $lookups): array
    {
        return array_map(fn (array $expense): array => [
            (string) $expense['date'],
            $this->vehicleName($lookups, (string) $expense['vehicle']),
            (string) $expense['category'],
            $this->money((int) $expense['amount_cents']),
            $expense['invoice'] === null ? '' : ($this->invoiceNumbers[(string) $expense['invoice']] ?? (string) $expense['invoice']),
            $expense['invoice_missing'] ? 'Yes' : 'No',
            $expense['reviewed'] ? 'Yes' : 'No',
            $expense['cancelled'] ? 'Yes' : 'No',
        ], $expenses);
    }

    /**
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     */
    private function vehicleName(array $lookups, string $id): string
    {
        foreach ($lookups['vehicles'] as $vehicle) {
            if ($vehicle['id'] === $id) {
                return $vehicle['registration_number'];
            }
        }

        return $id;
    }

    /**
     * @param  array{vehicles: list<array{id: string|null, registration_number: string, group: array{id: string|null, name: string}}>, groups: list<array{id: string|null, name: string}>, drivers: list<array{id: string|null, name: string}>}  $lookups
     */
    private function driverName(array $lookups, string $id): string
    {
        foreach ($lookups['drivers'] as $driver) {
            if ($driver['id'] === $id) {
                return $driver['name'];
            }
        }

        return $id;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function items(mixed $value): array
    {
        if ($value instanceof Collection) {
            $value = $value->values()->all();
        }
        if (! is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $item) {
            $items[] = $this->row($item);
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(mixed $value): array
    {
        if ($value instanceof Collection) {
            return $value->all();
        }

        return is_array($value) ? $value : [];
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}

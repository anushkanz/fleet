<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Colombo'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function reportActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function reportPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('invoice.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, driver: string, group: string, category: string, supplier: string, file: string}
 */
function reportReady(): array
{
    $manager = reportActor(StaffRole::TransportManager);
    $type = ListItem::query()->firstOrCreate(
        ['list' => ListName::VehicleTypes, 'name' => 'Van'],
        ['active' => true],
    );
    $group = ListItem::query()->firstOrCreate(
        ['list' => ListName::VehicleGroups, 'name' => 'Colombo'],
        ['active' => true],
    );
    $fuel = ListItem::query()->firstOrCreate(
        ['list' => ListName::FuelTypes, 'name' => 'Diesel'],
        ['active' => true],
    );
    $vehicle = test()->postJson('/api/v1/vehicles', [
        'registration_number' => 'WP CAB-1234',
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 70,
        'current_mileage' => 12000,
    ])->json('vehicle.id');

    foreach (['insurance' => 'INS-100', 'revenue_licence' => 'REV-100'] as $documentType => $number) {
        $file = test()->post('/api/v1/files', ['file' => reportPdf()], ['Accept' => 'application/json'])->json('file.id');
        test()->postJson('/api/v1/vehicles/'.$vehicle.'/documents', [
            'type' => $documentType,
            'number' => $number,
            'starts_on' => '2026-01-01',
            'expires_on' => '2027-06-30',
            'file' => $file,
        ])->assertCreated();
    }

    $driver = test()->postJson('/api/v1/drivers', [
        'name' => 'Nimal Perera',
        'contact_details' => '077 000 0000',
        'licence_number' => 'B1234567',
        'licence_classes' => ['B'],
        'licence_expiry' => '2027-06-30',
    ])->json('driver.id');

    reportActor(StaffRole::Administrator);
    $category = test()->postJson('/api/v1/lists/expense-categories', ['name' => 'Parking'])->json('item.id');
    $supplier = test()->postJson('/api/v1/lists/suppliers', ['name' => 'City Fuel'])->json('item.id');

    Sanctum::actingAs($manager);
    $file = test()->post('/api/v1/files', ['file' => reportPdf()], ['Accept' => 'application/json'])->json('file.id');

    return [
        'vehicle' => $vehicle,
        'driver' => $driver,
        'group' => $group->ulid,
        'category' => $category,
        'supplier' => $supplier,
        'file' => $file,
    ];
}

function reportTrip(array $ready, array $overrides = []): string
{
    return test()->postJson('/api/v1/trips', [
        'date' => '2026-12-12',
        'vehicle' => $ready['vehicle'],
        'driver' => $ready['driver'],
        'start_mileage' => 12000,
        'end_mileage' => 12040,
        'details' => 'Office run',
        'use' => 'official',
        ...$overrides,
    ], ['Idempotency-Key' => (string) Str::ulid()])->assertCreated()->json('trip.id');
}

function reportExpense(array $ready, array $overrides = []): string
{
    return test()->postJson('/api/v1/expenses', [
        'date' => '2026-12-10',
        'vehicle' => $ready['vehicle'],
        'category' => $ready['category'],
        'description' => 'Depot parking',
        'amount' => 250000,
        'supplier' => $ready['supplier'],
        ...$overrides,
    ])->assertCreated()->json('expense.id');
}

function reportFill(array $ready, array $overrides = []): string
{
    return test()->postJson('/api/v1/fuel', [
        'date' => '2026-12-12',
        'vehicle' => $ready['vehicle'],
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
        'supplier' => $ready['supplier'],
        ...$overrides,
    ])->assertCreated()->json('fuel.id');
}

function reportPeriod(): string
{
    return 'from=2026-12-10&to=2026-12-16';
}

it('lets a senior manager and a transport manager read every report', function (StaffRole $role) {
    $ready = reportReady();
    reportActor($role);

    $this->getJson('/api/v1/reports/lookups')
        ->assertOk()
        ->assertJsonPath('vehicles.0.id', $ready['vehicle'])
        ->assertJsonPath('groups.0.id', $ready['group'])
        ->assertJsonPath('drivers.0.id', $ready['driver']);
    $this->getJson('/api/v1/reports/fleet?'.reportPeriod())->assertOk();
    $this->getJson('/api/v1/reports/vehicles?'.reportPeriod())->assertOk();
    $this->getJson('/api/v1/reports/vehicles/'.$ready['vehicle'].'?'.reportPeriod())->assertOk();
    $this->getJson('/api/v1/reports/groups?'.reportPeriod())->assertOk();
    $this->getJson('/api/v1/reports/drivers?'.reportPeriod())->assertOk();
    $this->getJson('/api/v1/reports/expenses?'.reportPeriod())->assertOk();
    $this->getJson('/api/v1/reports/fuel?'.reportPeriod())->assertOk();
    $this->getJson('/api/v1/reports/renewals?'.reportPeriod())->assertOk();
    $this->getJson('/api/v1/reports/use?'.reportPeriod())->assertOk();
})->with([StaffRole::SeniorManager, StaffRole::TransportManager]);

it('stops every other role from reading reports', function (StaffRole $role) {
    $ready = reportReady();
    reportActor($role);

    $this->getJson('/api/v1/reports/lookups')->assertForbidden();
    $this->getJson('/api/v1/reports/fleet?'.reportPeriod())->assertForbidden();
    $this->getJson('/api/v1/reports/vehicles?'.reportPeriod())->assertForbidden();
    $this->getJson('/api/v1/reports/vehicles/'.$ready['vehicle'].'?'.reportPeriod())->assertForbidden();
    $this->getJson('/api/v1/reports/groups?'.reportPeriod())->assertForbidden();
    $this->getJson('/api/v1/reports/drivers?'.reportPeriod())->assertForbidden();
    $this->getJson('/api/v1/reports/expenses?'.reportPeriod())->assertForbidden();
    $this->getJson('/api/v1/reports/fuel?'.reportPeriod())->assertForbidden();
    $this->getJson('/api/v1/reports/renewals?'.reportPeriod())->assertForbidden();
    $this->getJson('/api/v1/reports/use?'.reportPeriod())->assertForbidden();
})->with([StaffRole::SuperAdmin, StaffRole::Administrator, StaffRole::Clerk]);

it('asks a signed-out visitor to sign in for reports', function () {
    $ready = reportReady();
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/reports/lookups')->assertUnauthorized();
    $this->getJson('/api/v1/reports/fleet?'.reportPeriod())->assertUnauthorized();
    $this->getJson('/api/v1/reports/vehicles?'.reportPeriod())->assertUnauthorized();
    $this->getJson('/api/v1/reports/vehicles/'.$ready['vehicle'].'?'.reportPeriod())->assertUnauthorized();
    $this->getJson('/api/v1/reports/groups?'.reportPeriod())->assertUnauthorized();
    $this->getJson('/api/v1/reports/drivers?'.reportPeriod())->assertUnauthorized();
    $this->getJson('/api/v1/reports/expenses?'.reportPeriod())->assertUnauthorized();
    $this->getJson('/api/v1/reports/fuel?'.reportPeriod())->assertUnauthorized();
    $this->getJson('/api/v1/reports/renewals?'.reportPeriod())->assertUnauthorized();
    $this->getJson('/api/v1/reports/use?'.reportPeriod())->assertUnauthorized();
});

it('makes every total equal the sum of the entries behind it', function () {
    $ready = reportReady();
    reportActor(StaffRole::TransportManager);

    reportTrip($ready);
    $withoutInvoice = reportExpense($ready);
    $this->postJson('/api/v1/expenses/'.$withoutInvoice.'/review')->assertOk();

    $withInvoice = reportExpense($ready, [
        'date' => '2026-12-11',
        'description' => 'Highway parking',
        'amount' => 100000,
    ]);
    $this->postJson('/api/v1/invoices', [
        'supplier' => $ready['supplier'],
        'number' => 'INV-100',
        'date' => '2026-12-11',
        'total' => 100000,
        'file' => $ready['file'],
        'expenses' => [$withInvoice],
    ])->assertCreated();
    $this->postJson('/api/v1/expenses/'.$withInvoice.'/review')->assertOk();

    $fill = reportFill($ready);
    $fuelExpense = test()->getJson('/api/v1/fuel/'.$fill)->json('fuel.id');
    $expenseId = Expense::query()
        ->where('fuel_record_id', FuelRecord::query()->where('ulid', $fuelExpense)->value('id'))
        ->value('ulid');
    $this->postJson('/api/v1/expenses/'.$expenseId.'/review')->assertOk();

    reportActor(StaffRole::SeniorManager);
    $report = $this->getJson('/api/v1/reports/fleet?'.reportPeriod())->assertOk()->json('report');

    $tripKm = collect($report['entries']['trips'])->sum('kilometres');
    $fillLitres = collect($report['entries']['fuel'])->sum(fn (array $row): float => (float) $row['litres']);
    $fillCost = collect($report['entries']['fuel'])->sum('fill_cost_cents');
    $fuelExpenseTotal = collect($report['entries']['expenses'])
        ->filter(fn (array $row): bool => $row['category'] === 'Fuel')
        ->sum('amount_cents');
    $withInvoiceTotal = collect($report['entries']['expenses'])
        ->filter(fn (array $row): bool => $row['invoice_missing'] === false)
        ->sum('amount_cents');
    $withoutInvoiceTotal = collect($report['entries']['expenses'])
        ->filter(fn (array $row): bool => $row['invoice_missing'] === true)
        ->sum('amount_cents');

    expect($report['current']['trip_count'])->toBe(count($report['entries']['trips']))
        ->and($report['current']['kilometres'])->toBe($tripKm)
        ->and((float) $report['current']['fuel_litres'])->toBe($fillLitres)
        ->and($report['current']['fuel_fill_cost_cents'])->toBe($fillCost)
        ->and($report['current']['fuel_expense_cents'])->toBe($fuelExpenseTotal)
        ->and($report['current']['expense_with_invoice_cents'])->toBe($withInvoiceTotal)
        ->and($report['current']['expense_without_invoice_cents'])->toBe($withoutInvoiceTotal)
        ->and($report['current']['expense_total_cents'])->toBe($withInvoiceTotal + $withoutInvoiceTotal)
        ->and($report['current']['expense_invoice_difference_cents'])->toBe($withInvoiceTotal - $withoutInvoiceTotal)
        ->and($report['current']['fuel_price_per_litre_cents'])->toBe(3088)
        ->and($report['previous_period'])->toBe(['from' => '2026-12-03', 'to' => '2026-12-09'])
        ->and($report['missing_invoices'])->not->toBeEmpty();

    $vehicle = $this->getJson('/api/v1/reports/vehicles/'.$ready['vehicle'].'?'.reportPeriod())->assertOk()->json('report');
    expect($vehicle['current']['expense_total_cents'])->toBe($report['current']['expense_total_cents']);

    $groups = $this->getJson('/api/v1/reports/groups?'.reportPeriod())->assertOk()->json('report.groups');
    expect(collect($groups)->firstWhere('id', $ready['group'])['current']['trip_count'])->toBe(1);

    $drivers = $this->getJson('/api/v1/reports/drivers?'.reportPeriod())->assertOk()->json('report.drivers');
    $driver = collect($drivers)->firstWhere('id', $ready['driver']);
    expect($driver['current']['trip_count'])->toBe(count($driver['entries']['trips']))
        ->and($driver['current']['kilometres'])->toBe(collect($driver['entries']['trips'])->sum('kilometres'));

    $expenses = $this->getJson('/api/v1/reports/expenses?'.reportPeriod())->assertOk()->json('report');
    expect($expenses['current']['expense_total_cents'])->toBe(collect($expenses['entries']['expenses'])->sum('amount_cents'))
        ->and(collect($expenses['categories'])->sum('expense_total_cents'))->toBe($expenses['current']['expense_total_cents']);
});

it('keeps cancelled records and unreviewed expenses out of the main totals', function () {
    $ready = reportReady();
    reportActor(StaffRole::TransportManager);

    $kept = reportTrip($ready);
    $cancelledTrip = reportTrip($ready, [
        'date' => '2026-12-13',
        'start_mileage' => 12040,
        'end_mileage' => 12080,
        'details' => 'Cancelled run',
    ]);
    $this->postJson('/api/v1/trips/'.$cancelledTrip.'/cancel', ['reason' => 'Entered twice'])->assertOk();

    $reviewed = reportExpense($ready);
    $this->postJson('/api/v1/expenses/'.$reviewed.'/review')->assertOk();
    $unreviewed = reportExpense($ready, ['description' => 'Still waiting', 'amount' => 50000]);
    $cancelledExpense = reportExpense($ready, ['description' => 'Wrong amount', 'amount' => 75000]);
    $this->postJson('/api/v1/expenses/'.$cancelledExpense.'/cancel', ['reason' => 'Wrong amount'])->assertOk();

    reportActor(StaffRole::SeniorManager);
    $report = $this->getJson('/api/v1/reports/fleet?'.reportPeriod())->assertOk()->json('report');

    expect($report['current']['trip_count'])->toBe(1)
        ->and($report['current']['expense_total_cents'])->toBe(250000)
        ->and(collect($report['entries']['trips'])->pluck('id')->all())->toBe([$kept])
        ->and(collect($report['separate']['cancelled_trips'])->pluck('id')->all())->toBe([$cancelledTrip])
        ->and(collect($report['separate']['unreviewed_expenses'])->pluck('id')->all())->toBe([$unreviewed])
        ->and(collect($report['separate']['cancelled_expenses'])->pluck('id')->all())->toBe([$cancelledExpense]);
});

it('counts fuel once from the linked expense and compares with the previous period', function () {
    $ready = reportReady();
    reportActor(StaffRole::TransportManager);

    reportTrip($ready, [
        'date' => '2026-12-08',
        'start_mileage' => 12000,
        'end_mileage' => 12020,
        'details' => 'Previous run',
    ]);
    reportTrip($ready, [
        'start_mileage' => 12020,
        'end_mileage' => 12040,
    ]);

    $fill = reportFill($ready);
    $expenseId = Expense::query()
        ->where('fuel_record_id', FuelRecord::query()->where('ulid', $fill)->value('id'))
        ->value('ulid');
    $this->postJson('/api/v1/expenses/'.$expenseId.'/review')->assertOk();
    $this->patchJson('/api/v1/fuel/'.$fill, [
        'date' => '2026-12-12',
        'vehicle' => $ready['vehicle'],
        'mileage' => 12040,
        'litres' => '41.00',
        'cost' => 130000,
        'full_tank' => true,
        'method' => 'cash',
        'supplier' => $ready['supplier'],
    ])->assertOk();

    reportActor(StaffRole::SeniorManager);
    $report = $this->getJson('/api/v1/reports/fleet?'.reportPeriod())->assertOk()->json('report');

    expect($report['current']['fuel_fill_cost_cents'])->toBe(130000)
        ->and($report['current']['fuel_expense_cents'])->toBe(125050)
        ->and($report['current']['expense_total_cents'])->toBe(125050)
        ->and($report['current']['trip_count'])->toBe(1)
        ->and($report['previous']['trip_count'])->toBe(1)
        ->and($report['previous']['kilometres'])->toBe(20);
});

it('filters reports by vehicle, group and driver', function () {
    $ready = reportReady();
    reportActor(StaffRole::TransportManager);
    reportTrip($ready);

    $otherGroup = ListItem::query()->create(['list' => ListName::VehicleGroups, 'name' => 'Kandy', 'active' => true]);
    $type = ListItem::query()->where('list', ListName::VehicleTypes)->firstOrFail();
    $fuelType = ListItem::query()->where('list', ListName::FuelTypes)->firstOrFail();
    $otherVehicle = test()->postJson('/api/v1/vehicles', [
        'registration_number' => 'WP CAD-5678',
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $otherGroup->ulid,
        'fuel_type' => $fuelType->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 70,
        'current_mileage' => 8000,
    ])->json('vehicle.id');
    foreach (['insurance' => 'INS-200', 'revenue_licence' => 'REV-200'] as $documentType => $number) {
        $file = test()->post('/api/v1/files', ['file' => reportPdf()], ['Accept' => 'application/json'])->json('file.id');
        test()->postJson('/api/v1/vehicles/'.$otherVehicle.'/documents', [
            'type' => $documentType,
            'number' => $number,
            'starts_on' => '2026-01-01',
            'expires_on' => '2027-06-30',
            'file' => $file,
        ])->assertCreated();
    }
    $otherDriver = test()->postJson('/api/v1/drivers', [
        'name' => 'Kamal Silva',
        'contact_details' => '077 000 0001',
        'licence_number' => 'B7654321',
        'licence_classes' => ['B'],
        'licence_expiry' => '2027-06-30',
    ])->json('driver.id');
    reportTrip($ready, [
        'vehicle' => $otherVehicle,
        'driver' => $otherDriver,
        'start_mileage' => 8000,
        'end_mileage' => 8030,
        'details' => 'Kandy run',
    ]);

    reportActor(StaffRole::SeniorManager);
    $byVehicle = $this->getJson('/api/v1/reports/fleet?'.reportPeriod().'&vehicle='.$ready['vehicle'])->assertOk()->json('report');
    $byGroup = $this->getJson('/api/v1/reports/fleet?'.reportPeriod().'&group='.$ready['group'])->assertOk()->json('report');
    $byDriver = $this->getJson('/api/v1/reports/fleet?'.reportPeriod().'&driver='.$ready['driver'])->assertOk()->json('report');

    expect($byVehicle['current']['trip_count'])->toBe(1)
        ->and($byGroup['current']['trip_count'])->toBe(1)
        ->and($byDriver['current']['trip_count'])->toBe(1)
        ->and($this->getJson('/api/v1/reports/fleet?'.reportPeriod())->json('report.current.trip_count'))->toBe(2);
});

it('lists unusual fuel use, renewals due, and vehicle use days', function () {
    $ready = reportReady();
    reportActor(StaffRole::TransportManager);

    reportFill($ready, ['date' => '2026-12-10', 'mileage' => 12000, 'litres' => '40.00']);
    reportFill($ready, ['date' => '2026-12-12', 'mileage' => 12400, 'litres' => '40.00']);
    $unusual = reportFill($ready, ['date' => '2026-12-14', 'mileage' => 12600, 'litres' => '40.00']);

    $insuranceId = collect($this->getJson('/api/v1/vehicles/'.$ready['vehicle'].'/documents')->json('documents'))
        ->firstWhere('type', 'insurance')['id'];
    $file = $this->post('/api/v1/files', ['file' => reportPdf()], ['Accept' => 'application/json'])->json('file.id');
    $this->postJson('/api/v1/vehicles/'.$ready['vehicle'].'/documents/'.$insuranceId.'/renew', [
        'number' => 'INS-SOON',
        'starts_on' => '2026-01-01',
        'expires_on' => '2026-12-30',
        'file' => $file,
    ])->assertOk();

    reportTrip($ready, ['date' => '2026-12-12']);
    $this->postJson('/api/v1/jobs', [
        'purpose' => 'Site visit',
        'destination' => 'Kandy',
        'planned_start' => '2026-12-13T08:00:00+05:30',
        'planned_end' => '2026-12-13T12:00:00+05:30',
        'vehicle' => $ready['vehicle'],
        'driver' => $ready['driver'],
        'confirm_warnings' => true,
    ])->assertCreated();

    reportActor(StaffRole::Administrator);
    $garage = $this->postJson('/api/v1/lists/garages', ['name' => 'Harbour Garage'])->json('item.id');
    reportActor(StaffRole::TransportManager);
    $repair = $this->postJson('/api/v1/repairs', [
        'vehicle' => $ready['vehicle'],
        'garage' => $garage,
        'started_on' => '2026-12-15',
        'work_done' => 'Brakes',
        'parts' => 'Pads',
    ])->assertCreated()->json('repair.id');
    $this->postJson('/api/v1/repairs/'.$repair.'/close', ['ended_on' => '2026-12-16'])->assertOk();

    reportActor(StaffRole::SeniorManager);
    $fuel = $this->getJson('/api/v1/reports/fuel?'.reportPeriod())->assertOk()->json('report');
    expect($fuel['current']['unusual_count'])->toBe(1)
        ->and($fuel['fills'][0]['id'])->toBe($unusual);

    $renewals = $this->getJson('/api/v1/reports/renewals?'.reportPeriod())->assertOk()->json('report');
    expect($renewals['current']['due_count'])->toBe(1)
        ->and($renewals['current']['expiring_7'])->toBe(1)
        ->and($renewals['documents'][0]['number'])->toBe('INS-SOON');

    $use = $this->getJson('/api/v1/reports/use?'.reportPeriod())->assertOk()->json('report');
    expect($use['current']['used_days'])->toBe(2)
        ->and($use['current']['idle_days'])->toBe(5)
        ->and($use['current']['under_repair_days'])->toBe(2)
        ->and($use['vehicles'][0]['used_days'])->toBe(2);
});

it('refuses a period whose end is before the start', function () {
    reportReady();
    reportActor(StaffRole::SeniorManager);

    $this->getJson('/api/v1/reports/fleet?from=2026-12-16&to=2026-12-10')
        ->assertUnprocessable();
});

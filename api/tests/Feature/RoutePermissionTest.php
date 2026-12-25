<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Drivers\Models\Driver;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\Invoice;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Fuel\Enums\FuelMethod;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Imports\Enums\ImportKind;
use App\Modules\Imports\Models\SpreadsheetImport;
use App\Modules\Incidents\Models\Incident;
use App\Modules\Jobs\Models\Job;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Months\Models\ClosedMonth;
use App\Modules\Parts\Enums\PartKind;
use App\Modules\Parts\Models\VehiclePart;
use App\Modules\Repairs\Models\Repair;
use App\Modules\Reports\Models\ReportExport;
use App\Modules\Services\Models\ServicePlan;
use App\Modules\Services\Models\ServiceRecord;
use App\Modules\Services\Models\ServiceTypePlan;
use App\Modules\Trips\Enums\TripUse;
use App\Modules\Trips\Models\Trip;
use App\Modules\Vehicles\Enums\VehicleDocumentType;
use App\Modules\Vehicles\Enums\VehicleStatus;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * @return array<string, string>
 */
function permissionRecords(): array
{
    $owner = User::factory()->withRole(StaffRole::TransportManager)->create();
    $target = User::factory()->withRole(StaffRole::Clerk)->create();

    $type = ListItem::query()->create(['list' => ListName::VehicleTypes, 'name' => 'Van', 'active' => true]);
    $group = ListItem::query()->create(['list' => ListName::VehicleGroups, 'name' => 'Colombo', 'active' => true]);
    $fuelType = ListItem::query()->create(['list' => ListName::FuelTypes, 'name' => 'Diesel', 'active' => true]);
    $category = ListItem::query()->create(['list' => ListName::ExpenseCategories, 'name' => 'Fuel', 'active' => true]);
    $supplier = ListItem::query()->create(['list' => ListName::Suppliers, 'name' => 'City Fuel', 'active' => true]);
    $garage = ListItem::query()->create(['list' => ListName::Garages, 'name' => 'Harbour Garage', 'active' => true]);

    $file = StoredFile::query()->create([
        'disk' => 'files',
        'path' => 'invoices/sample.pdf',
        'original_name' => 'sample.pdf',
        'mime' => 'application/pdf',
        'size' => 12,
        'uploaded_by' => $owner->id,
    ]);

    $vehicle = Vehicle::query()->create([
        'registration_number' => 'WP CAB-1234',
        'registration_key' => 'WPCAB1234',
        'vehicle_type_id' => $type->id,
        'vehicle_group_id' => $group->id,
        'fuel_type_id' => $fuelType->id,
        'ownership' => 'owned',
        'status' => VehicleStatus::Available,
        'tank_size' => 60,
        'current_mileage' => 12000,
    ]);

    $driver = Driver::query()->create([
        'name' => 'Nimal Perera',
        'contact_details' => '077 000 0000',
        'licence_number' => 'B1234567',
        'licence_classes' => ['B'],
        'licence_expiry' => '2027-12-24',
    ]);

    $document = VehicleDocument::query()->create([
        'vehicle_id' => $vehicle->id,
        'type' => VehicleDocumentType::Insurance,
        'number' => 'INS-1',
        'starts_on' => '2026-01-01',
        'expires_on' => '2027-01-01',
        'stored_file_id' => $file->id,
        'current' => true,
    ]);

    $job = Job::query()->create([
        'purpose' => 'Site visit',
        'destination' => 'Colombo',
        'planned_start' => '2026-12-26 08:00:00',
        'planned_end' => '2026-12-26 12:00:00',
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'warnings_confirmed' => false,
    ]);

    $trip = Trip::query()->create([
        'trip_date' => '2026-12-10',
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'start_mileage' => 12000,
        'end_mileage' => 12040,
        'details' => 'Office to yard',
        'use' => TripUse::Official,
    ]);

    $fuel = FuelRecord::query()->create([
        'fuel_date' => '2026-12-10',
        'vehicle_id' => $vehicle->id,
        'mileage' => 12040,
        'litres_hundredths' => 4050,
        'cost_cents' => 150000,
        'full_tank' => true,
        'method' => FuelMethod::Cash,
        'supplier_id' => $supplier->id,
    ]);

    $invoice = Invoice::query()->create([
        'supplier_id' => $supplier->id,
        'invoice_number' => 'INV-100',
        'invoice_date' => '2026-12-11',
        'total_cents' => 100000,
        'file_id' => $file->id,
    ]);

    $expense = Expense::query()->create([
        'expense_date' => '2026-12-11',
        'vehicle_id' => $vehicle->id,
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'description' => 'Highway parking',
        'amount_cents' => 100000,
        'invoice_id' => $invoice->id,
    ]);

    $repair = Repair::query()->create([
        'vehicle_id' => $vehicle->id,
        'garage_id' => $garage->id,
        'started_on' => '2026-12-12',
        'work_done' => 'Brake pads',
        'parts' => 'Pads',
    ]);

    $typePlan = ServiceTypePlan::query()->create([
        'vehicle_type_id' => $type->id,
        'name' => 'Oil service',
        'interval_km' => 5000,
        'interval_months' => 6,
    ]);

    $servicePlan = ServicePlan::query()->create([
        'vehicle_id' => $vehicle->id,
        'service_type_plan_id' => $typePlan->id,
        'name' => 'Oil service',
        'interval_km' => 5000,
        'interval_months' => 6,
        'started_on' => '2026-12-01',
        'started_mileage' => 12000,
        'last_serviced_on' => '2026-12-01',
        'last_serviced_mileage' => 12000,
    ]);

    $serviceRecord = ServiceRecord::query()->create([
        'vehicle_id' => $vehicle->id,
        'service_plan_id' => $servicePlan->id,
        'serviced_on' => '2026-12-01',
        'mileage' => 12000,
        'work_done' => 'Oil change',
    ]);

    $vehiclePart = VehiclePart::query()->create([
        'vehicle_id' => $vehicle->id,
        'kind' => PartKind::Tyre,
        'fitted_on' => '2026-12-01',
        'fitted_mileage' => 12000,
        'position' => 'Front left',
        'life_km' => 40000,
        'life_months' => 36,
    ]);

    $incident = Incident::query()->create([
        'incident_date' => '2026-12-12',
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'place' => 'Galle Road',
        'description' => 'Minor bump',
        'police_station' => 'Colombo',
    ]);

    $import = SpreadsheetImport::query()->create([
        'kind' => ImportKind::Vehicles,
        'imported_by' => $owner->id,
    ]);

    $month = ClosedMonth::query()->create([
        'year' => 2026,
        'month' => 11,
        'closed_at' => now(),
        'closed_by_user_id' => $owner->id,
    ]);

    $export = ReportExport::query()->create([
        'user_id' => $owner->id,
        'report' => 'fleet',
        'format' => 'pdf',
        'include_charts' => true,
        'from_date' => '2026-12-10',
        'to_date' => '2026-12-16',
        'status' => 'queued',
        'expires_at' => now()->addDays(30),
    ]);

    return [
        'user' => (string) $target->ulid,
        'vehicle' => (string) $vehicle->ulid,
        'driver' => (string) $driver->ulid,
        'document' => (string) $document->ulid,
        'job' => (string) $job->ulid,
        'trip' => (string) $trip->ulid,
        'fuel' => (string) $fuel->ulid,
        'file' => (string) $file->ulid,
        'invoice' => (string) $invoice->ulid,
        'expense' => (string) $expense->ulid,
        'repair' => (string) $repair->ulid,
        'service_type_plan' => (string) $typePlan->ulid,
        'service_plan' => (string) $servicePlan->ulid,
        'service_record' => (string) $serviceRecord->ulid,
        'vehicle_part' => (string) $vehiclePart->ulid,
        'incident' => (string) $incident->ulid,
        'import' => (string) $import->ulid,
        'month' => (string) $month->ulid,
        'export' => (string) $export->ulid,
        'list_item' => (string) $type->ulid,
        'failed_job' => '00000000-0000-4000-8000-000000000000',
        'owner' => (string) $owner->ulid,
    ];
}

/**
 * @param  list<StaffRole>|string  $access
 * @return array{route: string, method: string, path: string, access: list<StaffRole>|string}
 */
function permissionCase(string $route, string $method, string $path, array|string $access): array
{
    return [
        'route' => $route,
        'method' => $method,
        'path' => $path,
        'access' => $access,
    ];
}

/**
 * @param  array<string, string>  $ids
 * @return list<array{route: string, method: string, path: string, access: list<StaffRole>|string}>
 */
function permissionMatrix(array $ids): array
{
    $admins = [StaffRole::SuperAdmin, StaffRole::Administrator];
    $entry = [StaffRole::TransportManager, StaffRole::Clerk];
    $manager = [StaffRole::TransportManager];
    $reports = [StaffRole::TransportManager, StaffRole::SeniorManager];
    $invoices = [StaffRole::TransportManager, StaffRole::Clerk, StaffRole::SeniorManager];
    $filesOpen = [StaffRole::TransportManager, StaffRole::Clerk, StaffRole::SeniorManager];
    $monthsRead = [StaffRole::TransportManager, StaffRole::SeniorManager];
    $period = 'from=2026-12-10&to=2026-12-16';

    $cases = [
        permissionCase('GET api/v1/health', 'GET', '/api/v1/health', 'public'),
        permissionCase('POST api/v1/sign-in', 'POST', '/api/v1/sign-in', 'public'),
        permissionCase('POST api/v1/two-step', 'POST', '/api/v1/two-step', 'public'),
        permissionCase('POST api/v1/two-step/setup', 'POST', '/api/v1/two-step/setup', 'public'),
        permissionCase('POST api/v1/forgot-password', 'POST', '/api/v1/forgot-password', 'public'),
        permissionCase('POST api/v1/set-password', 'POST', '/api/v1/set-password', 'public'),
        permissionCase('POST api/v1/sign-out', 'POST', '/api/v1/sign-out', 'signed-in'),
        permissionCase('PUT api/v1/language', 'PUT', '/api/v1/language', 'signed-in'),
        permissionCase('GET api/v1/translations', 'GET', '/api/v1/translations', 'signed-in'),
        permissionCase('GET api/v1/translations/review', 'GET', '/api/v1/translations/review', 'signed-in'),
        permissionCase('PUT api/v1/translations', 'PUT', '/api/v1/translations', 'signed-in'),
        permissionCase('GET api/v1/users', 'GET', '/api/v1/users', $admins),
        permissionCase('POST api/v1/users', 'POST', '/api/v1/users', $admins),
        permissionCase('GET api/v1/users/{user}', 'GET', '/api/v1/users/'.$ids['user'], $admins),
        permissionCase('PATCH api/v1/users/{user}', 'PATCH', '/api/v1/users/'.$ids['user'], $admins),
        permissionCase('POST api/v1/users/{user}/deactivate', 'POST', '/api/v1/users/'.$ids['user'].'/deactivate', $admins),
        permissionCase('POST api/v1/users/{user}/reactivate', 'POST', '/api/v1/users/'.$ids['user'].'/reactivate', $admins),
        permissionCase('POST api/v1/users/{user}/resend-invitation', 'POST', '/api/v1/users/'.$ids['user'].'/resend-invitation', $admins),
        permissionCase('POST api/v1/users/{user}/reset-two-step', 'POST', '/api/v1/users/'.$ids['user'].'/reset-two-step', $admins),
        permissionCase('GET api/v1/history', 'GET', '/api/v1/history', [StaffRole::SeniorManager]),
        permissionCase('GET api/v1/failed-jobs', 'GET', '/api/v1/failed-jobs', $admins),
        permissionCase('POST api/v1/failed-jobs/{failedJob}/retry', 'POST', '/api/v1/failed-jobs/'.$ids['failed_job'].'/retry', $admins),
        permissionCase('POST api/v1/files', 'POST', '/api/v1/files', $entry),
        permissionCase('GET api/v1/files/{file}', 'GET', '/api/v1/files/'.$ids['file'], $filesOpen),
        permissionCase('POST api/v1/files/{file}/link', 'POST', '/api/v1/files/'.$ids['file'].'/link', $filesOpen),
        permissionCase('GET api/v1/settings', 'GET', '/api/v1/settings', $admins),
        permissionCase('PUT api/v1/settings', 'PUT', '/api/v1/settings', $admins),
        permissionCase('GET api/v1/vehicles', 'GET', '/api/v1/vehicles', $entry),
        permissionCase('POST api/v1/vehicles', 'POST', '/api/v1/vehicles', $manager),
        permissionCase('GET api/v1/vehicles/{vehicle}', 'GET', '/api/v1/vehicles/'.$ids['vehicle'], $entry),
        permissionCase('PATCH api/v1/vehicles/{vehicle}', 'PATCH', '/api/v1/vehicles/'.$ids['vehicle'], $manager),
        permissionCase('POST api/v1/vehicles/{vehicle}/cancel', 'POST', '/api/v1/vehicles/'.$ids['vehicle'].'/cancel', $manager),
        permissionCase('GET api/v1/vehicles/{vehicle}/documents', 'GET', '/api/v1/vehicles/'.$ids['vehicle'].'/documents', $manager),
        permissionCase('POST api/v1/vehicles/{vehicle}/documents', 'POST', '/api/v1/vehicles/'.$ids['vehicle'].'/documents', $manager),
        permissionCase('POST api/v1/vehicles/{vehicle}/documents/{document}/renew', 'POST', '/api/v1/vehicles/'.$ids['vehicle'].'/documents/'.$ids['document'].'/renew', $manager),
        permissionCase('GET api/v1/drivers', 'GET', '/api/v1/drivers', $entry),
        permissionCase('POST api/v1/drivers', 'POST', '/api/v1/drivers', $manager),
        permissionCase('GET api/v1/drivers/{driver}', 'GET', '/api/v1/drivers/'.$ids['driver'], $entry),
        permissionCase('PATCH api/v1/drivers/{driver}', 'PATCH', '/api/v1/drivers/'.$ids['driver'], $manager),
        permissionCase('POST api/v1/drivers/{driver}/cancel', 'POST', '/api/v1/drivers/'.$ids['driver'].'/cancel', $manager),
        permissionCase('POST api/v1/drivers/{driver}/not-working', 'POST', '/api/v1/drivers/'.$ids['driver'].'/not-working', $manager),
        permissionCase('POST api/v1/drivers/{driver}/working', 'POST', '/api/v1/drivers/'.$ids['driver'].'/working', $manager),
        permissionCase('GET api/v1/jobs', 'GET', '/api/v1/jobs', $entry),
        permissionCase('POST api/v1/jobs', 'POST', '/api/v1/jobs', $manager),
        permissionCase('GET api/v1/jobs/{job}', 'GET', '/api/v1/jobs/'.$ids['job'], $entry),
        permissionCase('PATCH api/v1/jobs/{job}', 'PATCH', '/api/v1/jobs/'.$ids['job'], $manager),
        permissionCase('POST api/v1/jobs/{job}/cancel', 'POST', '/api/v1/jobs/'.$ids['job'].'/cancel', $manager),
        permissionCase('GET api/v1/trips', 'GET', '/api/v1/trips', $entry),
        permissionCase('POST api/v1/trips', 'POST', '/api/v1/trips', $entry),
        permissionCase('GET api/v1/trips/print', 'GET', '/api/v1/trips/print', $entry),
        permissionCase('GET api/v1/trips/{trip}', 'GET', '/api/v1/trips/'.$ids['trip'], $entry),
        permissionCase('PATCH api/v1/trips/{trip}', 'PATCH', '/api/v1/trips/'.$ids['trip'], $entry),
        permissionCase('POST api/v1/trips/{trip}/cancel', 'POST', '/api/v1/trips/'.$ids['trip'].'/cancel', $entry),
        permissionCase('POST api/v1/trips/{trip}/review', 'POST', '/api/v1/trips/'.$ids['trip'].'/review', $manager),
        permissionCase('GET api/v1/invoices', 'GET', '/api/v1/invoices', $invoices),
        permissionCase('POST api/v1/invoices', 'POST', '/api/v1/invoices', $entry),
        permissionCase('GET api/v1/invoices/{invoice}', 'GET', '/api/v1/invoices/'.$ids['invoice'], $invoices),
        permissionCase('PATCH api/v1/invoices/{invoice}', 'PATCH', '/api/v1/invoices/'.$ids['invoice'], $entry),
        permissionCase('POST api/v1/invoices/{invoice}/cancel', 'POST', '/api/v1/invoices/'.$ids['invoice'].'/cancel', $entry),
        permissionCase('GET api/v1/expenses', 'GET', '/api/v1/expenses', $entry),
        permissionCase('POST api/v1/expenses', 'POST', '/api/v1/expenses', $entry),
        permissionCase('GET api/v1/expenses/{expense}', 'GET', '/api/v1/expenses/'.$ids['expense'], $entry),
        permissionCase('PATCH api/v1/expenses/{expense}', 'PATCH', '/api/v1/expenses/'.$ids['expense'], $entry),
        permissionCase('POST api/v1/expenses/{expense}/cancel', 'POST', '/api/v1/expenses/'.$ids['expense'].'/cancel', $entry),
        permissionCase('POST api/v1/expenses/{expense}/review', 'POST', '/api/v1/expenses/'.$ids['expense'].'/review', $manager),
        permissionCase('GET api/v1/reminders', 'GET', '/api/v1/reminders', $entry),
        permissionCase('GET api/v1/months', 'GET', '/api/v1/months', $monthsRead),
        permissionCase('POST api/v1/months/close', 'POST', '/api/v1/months/close', $manager),
        permissionCase('POST api/v1/months/{month}/reopen', 'POST', '/api/v1/months/'.$ids['month'].'/reopen', $manager),
        permissionCase('GET api/v1/month-changes', 'GET', '/api/v1/month-changes', $monthsRead),
        permissionCase('GET api/v1/reports/lookups', 'GET', '/api/v1/reports/lookups', $reports),
        permissionCase('GET api/v1/reports/fleet', 'GET', '/api/v1/reports/fleet?'.$period, $reports),
        permissionCase('GET api/v1/reports/vehicles', 'GET', '/api/v1/reports/vehicles?'.$period, $reports),
        permissionCase('GET api/v1/reports/vehicles/{vehicle}', 'GET', '/api/v1/reports/vehicles/'.$ids['vehicle'].'?'.$period, $reports),
        permissionCase('GET api/v1/reports/groups', 'GET', '/api/v1/reports/groups?'.$period, $reports),
        permissionCase('GET api/v1/reports/drivers', 'GET', '/api/v1/reports/drivers?'.$period, $reports),
        permissionCase('GET api/v1/reports/expenses', 'GET', '/api/v1/reports/expenses?'.$period, $reports),
        permissionCase('GET api/v1/reports/fuel', 'GET', '/api/v1/reports/fuel?'.$period, $reports),
        permissionCase('GET api/v1/reports/renewals', 'GET', '/api/v1/reports/renewals?'.$period, $reports),
        permissionCase('GET api/v1/reports/use', 'GET', '/api/v1/reports/use?'.$period, $reports),
        permissionCase('GET api/v1/reports/exports', 'GET', '/api/v1/reports/exports', $reports),
        permissionCase('POST api/v1/reports/exports', 'POST', '/api/v1/reports/exports', $reports),
        permissionCase('GET api/v1/reports/exports/{reportExport}', 'GET', '/api/v1/reports/exports/'.$ids['export'], $reports),
        permissionCase('GET api/v1/reports/exports/{reportExport}/file', 'GET', '/api/v1/reports/exports/'.$ids['export'].'/file', $reports),
        permissionCase('GET api/v1/repairs', 'GET', '/api/v1/repairs', $entry),
        permissionCase('POST api/v1/repairs', 'POST', '/api/v1/repairs', $entry),
        permissionCase('GET api/v1/repairs/{repair}', 'GET', '/api/v1/repairs/'.$ids['repair'], $entry),
        permissionCase('PATCH api/v1/repairs/{repair}', 'PATCH', '/api/v1/repairs/'.$ids['repair'], $entry),
        permissionCase('POST api/v1/repairs/{repair}/close', 'POST', '/api/v1/repairs/'.$ids['repair'].'/close', $entry),
        permissionCase('POST api/v1/repairs/{repair}/cancel', 'POST', '/api/v1/repairs/'.$ids['repair'].'/cancel', $entry),
        permissionCase('GET api/v1/service-type-plans', 'GET', '/api/v1/service-type-plans', $entry),
        permissionCase('POST api/v1/service-type-plans', 'POST', '/api/v1/service-type-plans', $entry),
        permissionCase('GET api/v1/service-type-plans/{serviceTypePlan}', 'GET', '/api/v1/service-type-plans/'.$ids['service_type_plan'], $entry),
        permissionCase('PATCH api/v1/service-type-plans/{serviceTypePlan}', 'PATCH', '/api/v1/service-type-plans/'.$ids['service_type_plan'], $entry),
        permissionCase('POST api/v1/service-type-plans/{serviceTypePlan}/cancel', 'POST', '/api/v1/service-type-plans/'.$ids['service_type_plan'].'/cancel', $entry),
        permissionCase('GET api/v1/service-plans', 'GET', '/api/v1/service-plans', $entry),
        permissionCase('POST api/v1/service-plans', 'POST', '/api/v1/service-plans', $entry),
        permissionCase('GET api/v1/service-plans/{servicePlan}', 'GET', '/api/v1/service-plans/'.$ids['service_plan'], $entry),
        permissionCase('PATCH api/v1/service-plans/{servicePlan}', 'PATCH', '/api/v1/service-plans/'.$ids['service_plan'], $entry),
        permissionCase('POST api/v1/service-plans/{servicePlan}/cancel', 'POST', '/api/v1/service-plans/'.$ids['service_plan'].'/cancel', $entry),
        permissionCase('GET api/v1/service-records', 'GET', '/api/v1/service-records', $entry),
        permissionCase('POST api/v1/service-records', 'POST', '/api/v1/service-records', $entry),
        permissionCase('GET api/v1/service-records/{serviceRecord}', 'GET', '/api/v1/service-records/'.$ids['service_record'], $entry),
        permissionCase('PATCH api/v1/service-records/{serviceRecord}', 'PATCH', '/api/v1/service-records/'.$ids['service_record'], $entry),
        permissionCase('POST api/v1/service-records/{serviceRecord}/cancel', 'POST', '/api/v1/service-records/'.$ids['service_record'].'/cancel', $entry),
        permissionCase('GET api/v1/vehicle-parts', 'GET', '/api/v1/vehicle-parts', $entry),
        permissionCase('POST api/v1/vehicle-parts', 'POST', '/api/v1/vehicle-parts', $entry),
        permissionCase('GET api/v1/vehicle-parts/{vehiclePart}', 'GET', '/api/v1/vehicle-parts/'.$ids['vehicle_part'], $entry),
        permissionCase('PATCH api/v1/vehicle-parts/{vehiclePart}', 'PATCH', '/api/v1/vehicle-parts/'.$ids['vehicle_part'], $entry),
        permissionCase('POST api/v1/vehicle-parts/{vehiclePart}/replace', 'POST', '/api/v1/vehicle-parts/'.$ids['vehicle_part'].'/replace', $entry),
        permissionCase('POST api/v1/vehicle-parts/{vehiclePart}/cancel', 'POST', '/api/v1/vehicle-parts/'.$ids['vehicle_part'].'/cancel', $entry),
        permissionCase('GET api/v1/incidents', 'GET', '/api/v1/incidents', $entry),
        permissionCase('POST api/v1/incidents', 'POST', '/api/v1/incidents', $entry),
        permissionCase('GET api/v1/incidents/{incident}', 'GET', '/api/v1/incidents/'.$ids['incident'], $entry),
        permissionCase('PATCH api/v1/incidents/{incident}', 'PATCH', '/api/v1/incidents/'.$ids['incident'], $entry),
        permissionCase('POST api/v1/incidents/{incident}/cancel', 'POST', '/api/v1/incidents/'.$ids['incident'].'/cancel', $entry),
        permissionCase('POST api/v1/incidents/{incident}/fine/pay', 'POST', '/api/v1/incidents/'.$ids['incident'].'/fine/pay', $entry),
        permissionCase('POST api/v1/incidents/{incident}/fine/court', 'POST', '/api/v1/incidents/'.$ids['incident'].'/fine/court', $entry),
        permissionCase('POST api/v1/incidents/{incident}/fine/close', 'POST', '/api/v1/incidents/'.$ids['incident'].'/fine/close', $entry),
        permissionCase('POST api/v1/incidents/{incident}/claim/claimed', 'POST', '/api/v1/incidents/'.$ids['incident'].'/claim/claimed', $entry),
        permissionCase('POST api/v1/incidents/{incident}/claim/paid', 'POST', '/api/v1/incidents/'.$ids['incident'].'/claim/paid', $entry),
        permissionCase('POST api/v1/incidents/{incident}/claim/refuse', 'POST', '/api/v1/incidents/'.$ids['incident'].'/claim/refuse', $entry),
        permissionCase('GET api/v1/fuel', 'GET', '/api/v1/fuel', $entry),
        permissionCase('POST api/v1/fuel', 'POST', '/api/v1/fuel', $entry),
        permissionCase('GET api/v1/fuel/{fuel}', 'GET', '/api/v1/fuel/'.$ids['fuel'], $entry),
        permissionCase('PATCH api/v1/fuel/{fuel}', 'PATCH', '/api/v1/fuel/'.$ids['fuel'], $entry),
        permissionCase('POST api/v1/fuel/{fuel}/cancel', 'POST', '/api/v1/fuel/'.$ids['fuel'].'/cancel', $entry),
        permissionCase('GET api/v1/imports', 'GET', '/api/v1/imports', $manager),
        permissionCase('GET api/v1/imports/templates/{kind}', 'GET', '/api/v1/imports/templates/vehicles?format=csv', $manager),
        permissionCase('POST api/v1/imports/{kind}/preview', 'POST', '/api/v1/imports/vehicles/preview', $manager),
        permissionCase('POST api/v1/imports/{kind}', 'POST', '/api/v1/imports/vehicles', $manager),
        permissionCase('POST api/v1/imports/{import}/undo', 'POST', '/api/v1/imports/'.$ids['import'].'/undo', $manager),
    ];

    foreach (ListName::cases() as $list) {
        $read = match ($list) {
            ListName::VehicleTypes => [
                StaffRole::SuperAdmin,
                StaffRole::Administrator,
                StaffRole::TransportManager,
                StaffRole::Clerk,
            ],
            ListName::VehicleGroups, ListName::FuelTypes => [
                StaffRole::SuperAdmin,
                StaffRole::Administrator,
                StaffRole::TransportManager,
            ],
            ListName::ExpenseCategories, ListName::Suppliers, ListName::Garages => [
                StaffRole::SuperAdmin,
                StaffRole::Administrator,
                StaffRole::TransportManager,
                StaffRole::Clerk,
            ],
        };

        $cases[] = permissionCase('GET api/v1/lists/{list}', 'GET', '/api/v1/lists/'.$list->value, $read);
        $cases[] = permissionCase('POST api/v1/lists/{list}', 'POST', '/api/v1/lists/'.$list->value, $admins);
        $cases[] = permissionCase('PATCH api/v1/lists/{list}/{item}', 'PATCH', '/api/v1/lists/'.$list->value.'/'.$ids['list_item'], $admins);
        $cases[] = permissionCase('POST api/v1/lists/{list}/{item}/switch-off', 'POST', '/api/v1/lists/'.$list->value.'/'.$ids['list_item'].'/switch-off', $admins);
        $cases[] = permissionCase('POST api/v1/lists/{list}/{item}/switch-on', 'POST', '/api/v1/lists/'.$list->value.'/'.$ids['list_item'].'/switch-on', $admins);
    }

    return $cases;
}

function hitPermissionRoute(string $method, string $path): TestResponse
{
    return match ($method) {
        'GET' => test()->getJson($path),
        'POST' => test()->postJson($path, []),
        'PATCH' => test()->patchJson($path, []),
        'PUT' => test()->putJson($path, []),
        default => throw new InvalidArgumentException($method),
    };
}

it('covers every registered API route in the permission matrix', function () {
    $ids = permissionRecords();
    $registered = collect(Route::getRoutes())
        ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/v1/'))
        ->map(fn ($route): string => strtoupper(explode('|', $route->methods()[0])[0]).' '.$route->uri())
        ->unique()
        ->sort()
        ->values();

    $covered = collect(permissionMatrix($ids))
        ->pluck('route')
        ->unique()
        ->sort()
        ->values();

    expect($covered->all())->toBe($registered->all());
});

it('asks a signed-out visitor to sign in for every authenticated API route', function () {
    $ids = permissionRecords();

    foreach (permissionMatrix($ids) as $case) {
        if ($case['route'] === 'POST api/v1/sign-out') {
            continue;
        }

        $response = hitPermissionRoute($case['method'], $case['path']);

        if ($case['access'] === 'public') {
            expect($response->status())->not->toBe(401);
        } else {
            $response->assertUnauthorized();
        }
    }

    $this->postJson('/api/v1/sign-out')->assertUnauthorized();
});

it('lets every signed-in role sign out', function (StaffRole $role) {
    Sanctum::actingAs(User::factory()->withRole($role)->create());

    $this->postJson('/api/v1/sign-out')->assertOk();
})->with(StaffRole::cases());

it('checks every role on every API route', function (StaffRole $role) {
    $ids = permissionRecords();
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    foreach (permissionMatrix($ids) as $case) {
        if ($case['route'] === 'POST api/v1/sign-out') {
            continue;
        }

        if (str_contains($case['route'], 'reports/exports/{reportExport}')) {
            $export = ReportExport::query()->where('ulid', $ids['export'])->firstOrFail();
            $export->forceFill(['user_id' => $user->id])->save();
        }

        $response = hitPermissionRoute($case['method'], $case['path']);
        $allowed = $case['access'] === 'public'
            || $case['access'] === 'signed-in'
            || in_array($role, $case['access'], true);

        if ($allowed) {
            expect($response->status())
                ->not->toBe(401)
                ->not->toBe(403);
        } else {
            $response->assertForbidden();
        }
    }
})->with(StaffRole::cases());

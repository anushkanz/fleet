<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Drivers\Models\Driver;
use App\Modules\Imports\Models\SpreadsheetImport;
use App\Modules\Imports\Support\Spreadsheet;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function importsActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function importLists(): void
{
    ListItem::query()->create(['list' => ListName::VehicleTypes, 'name' => 'Van', 'active' => true]);
    ListItem::query()->create(['list' => ListName::VehicleGroups, 'name' => 'Colombo', 'active' => true]);
    ListItem::query()->create(['list' => ListName::FuelTypes, 'name' => 'Diesel', 'active' => true]);
}

function csvFile(string $name, string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents);
}

function vehiclesCsv(string $registration = 'WP CAB-1234'): string
{
    return "registration_number,vehicle_type,vehicle_group,fuel_type,ownership,status,tank_size,current_mileage\n".
        "{$registration},Van,Colombo,Diesel,Organisation,available,70,12000\n";
}

function driversCsv(string $licence = 'B1234567'): string
{
    return "name,contact_details,licence_number,licence_classes,licence_expiry\n".
        "Nimal Perera,077 000 0000,{$licence},\"B, C\",2027-06-30\n";
}

function documentsCsv(string $fileName = 'insurance.pdf'): string
{
    return "registration_number,type,number,starts_on,expires_on,file_name\n".
        "WP CAB-1234,insurance,INS-100,2026-01-01,2027-06-30,{$fileName}\n";
}

function importPdf(string $name = 'insurance.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

it('lets a transport manager download templates, preview problems and import all or nothing', function () {
    importsActor(StaffRole::TransportManager);
    importLists();

    $this->get('/api/v1/imports/templates/vehicles?format=csv')
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertSee('registration_number,vehicle_type,vehicle_group', false);

    $xlsx = $this->get('/api/v1/imports/templates/drivers?format=xlsx')->assertOk();
    expect($xlsx->headers->get('content-type'))->toContain('spreadsheetml.sheet');

    $this->post('/api/v1/imports/vehicles/preview', [
        'file' => csvFile('vehicles.csv', vehiclesCsv()),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('can_save', true)
        ->assertJsonPath('problems', []);

    $bad = "registration_number,vehicle_type,vehicle_group,fuel_type,ownership,status,tank_size,current_mileage\n".
        "WP CAB-1234,Van,Colombo,Diesel,Organisation,available,70,12000\n".
        ",Missing,Colombo,Diesel,Organisation,available,nope,12.5\n";

    $this->post('/api/v1/imports/vehicles/preview', [
        'file' => csvFile('vehicles.csv', $bad),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('can_save', false)
        ->assertJsonPath('problems.0.row', 3);

    $this->post('/api/v1/imports/vehicles', [
        'file' => csvFile('vehicles.csv', $bad),
    ], ['Accept' => 'application/json'])->assertUnprocessable();

    expect(Vehicle::query()->count())->toBe(0);

    $created = $this->post('/api/v1/imports/vehicles', [
        'file' => csvFile('vehicles.csv', vehiclesCsv()),
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('import.kind', 'vehicles')
        ->assertJsonPath('import.can_undo', true);

    $this->getJson('/api/v1/vehicles')
        ->assertOk()
        ->assertJsonPath('vehicles.0.registration_number', 'WP CAB-1234');

    $this->post('/api/v1/imports/vehicles', [
        'file' => csvFile('vehicles.csv', vehiclesCsv()),
    ], ['Accept' => 'application/json'])->assertUnprocessable();

    $this->post('/api/v1/imports/drivers', [
        'file' => csvFile('drivers.csv', driversCsv()),
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->post('/api/v1/imports/drivers', [
        'file' => csvFile('drivers.csv', driversCsv()),
    ], ['Accept' => 'application/json'])->assertCreated();

    expect(Driver::query()->count())->toBe(2);

    $this->post('/api/v1/files', ['file' => importPdf()], ['Accept' => 'application/json'])->assertCreated();

    $this->post('/api/v1/imports/documents/preview', [
        'file' => csvFile('documents.csv', documentsCsv()),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('can_save', true);

    $this->post('/api/v1/imports/documents', [
        'file' => csvFile('documents.csv', documentsCsv()),
    ], ['Accept' => 'application/json'])->assertCreated();

    expect(VehicleDocument::query()->count())->toBe(1);

    $importId = $created->json('import.id');
    $this->postJson('/api/v1/imports/'.$importId.'/undo', ['reason' => 'Wrong file'])
        ->assertStatus(409);

    $driverImport = SpreadsheetImport::query()->where('kind', 'drivers')->orderBy('id')->first();
    $this->postJson('/api/v1/imports/'.$driverImport?->ulid.'/undo', ['reason' => 'Wrong file'])
        ->assertOk()
        ->assertJsonPath('import.undone', true);

    expect(Driver::query()->whereNotNull('cancelled_at')->count())->toBe(1);
});

it('refuses a document import without the uploaded file and undoes an unused import', function () {
    importsActor(StaffRole::TransportManager);
    importLists();

    $this->post('/api/v1/imports/vehicles', [
        'file' => csvFile('vehicles.csv', vehiclesCsv()),
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->post('/api/v1/imports/documents/preview', [
        'file' => csvFile('documents.csv', documentsCsv()),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('can_save', false)
        ->assertJsonPath('problems.0.row', 2);

    $vehicleImport = SpreadsheetImport::query()->where('kind', 'vehicles')->first();
    $this->postJson('/api/v1/imports/'.$vehicleImport?->ulid.'/undo', ['reason' => 'Start again'])
        ->assertOk()
        ->assertJsonPath('import.undone', true);

    expect(Vehicle::query()->whereNotNull('cancelled_at')->count())->toBe(1);

    $this->getJson('/api/v1/imports')
        ->assertOk()
        ->assertJsonPath('imports.0.undone', true);
});

it('stops every role except the transport manager from using import routes', function (StaffRole $role) {
    importsActor(StaffRole::TransportManager);
    importLists();
    $created = $this->post('/api/v1/imports/vehicles', [
        'file' => csvFile('vehicles.csv', vehiclesCsv()),
    ], ['Accept' => 'application/json'])->assertCreated();
    $id = $created->json('import.id');

    importsActor($role);

    $this->getJson('/api/v1/imports')->assertForbidden();
    $this->get('/api/v1/imports/templates/vehicles?format=csv')->assertForbidden();
    $this->get('/api/v1/imports/templates/drivers?format=xlsx')->assertForbidden();
    $this->get('/api/v1/imports/templates/documents?format=csv')->assertForbidden();
    $this->post('/api/v1/imports/vehicles/preview', [
        'file' => csvFile('vehicles.csv', vehiclesCsv('WP CAB-9999')),
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->post('/api/v1/imports/drivers/preview', [
        'file' => csvFile('drivers.csv', driversCsv('B0000001')),
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->post('/api/v1/imports/documents/preview', [
        'file' => csvFile('documents.csv', documentsCsv()),
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->post('/api/v1/imports/vehicles', [
        'file' => csvFile('vehicles.csv', vehiclesCsv('WP CAB-9999')),
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->post('/api/v1/imports/drivers', [
        'file' => csvFile('drivers.csv', driversCsv('B0000001')),
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->post('/api/v1/imports/documents', [
        'file' => csvFile('documents.csv', documentsCsv()),
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->postJson('/api/v1/imports/'.$id.'/undo', ['reason' => 'No'])->assertForbidden();

    expect(Vehicle::query()->count())->toBe(1);
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::Clerk,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in', function () {
    $this->getJson('/api/v1/imports')->assertUnauthorized();
    $this->get('/api/v1/imports/templates/vehicles')->assertUnauthorized();
    $this->post('/api/v1/imports/vehicles/preview', [], ['Accept' => 'application/json'])->assertUnauthorized();
    $this->post('/api/v1/imports/vehicles', [], ['Accept' => 'application/json'])->assertUnauthorized();
    $this->postJson('/api/v1/imports/01JIMPORT0000000000000000/undo', ['reason' => 'No'])->assertUnauthorized();
});

it('reads an excel vehicle template', function () {
    importsActor(StaffRole::TransportManager);
    importLists();

    $binary = Spreadsheet::xlsx(
        ['registration_number', 'vehicle_type', 'vehicle_group', 'fuel_type', 'ownership', 'status', 'tank_size', 'current_mileage'],
        [['WP CAB-5555', 'Van', 'Colombo', 'Diesel', 'Organisation', 'available', '70', '9000']],
    );

    $this->post('/api/v1/imports/vehicles', [
        'file' => UploadedFile::fake()->createWithContent('vehicles.xlsx', $binary),
    ], ['Accept' => 'application/json'])->assertCreated();

    expect(Vehicle::query()->where('registration_number', 'WP CAB-5555')->exists())->toBeTrue();
});

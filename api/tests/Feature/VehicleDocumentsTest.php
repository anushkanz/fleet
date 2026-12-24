<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Models\VehicleDocument;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Colombo'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function documentsActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function documentsPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('insurance.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

function documentsVehicleId(): string
{
    $type = ListItem::query()->create(['list' => ListName::VehicleTypes, 'name' => 'Van', 'active' => true]);
    $group = ListItem::query()->create(['list' => ListName::VehicleGroups, 'name' => 'Colombo', 'active' => true]);
    $fuel = ListItem::query()->create(['list' => ListName::FuelTypes, 'name' => 'Diesel', 'active' => true]);

    return test()->postJson('/api/v1/vehicles', [
        'registration_number' => 'WP CAB-1234',
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 70,
        'current_mileage' => 12000,
    ])->json('vehicle.id');
}

function documentsFileId(): string
{
    return test()->post('/api/v1/files', ['file' => documentsPdf()], ['Accept' => 'application/json'])->json('file.id');
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function documentPayload(array $overrides = []): array
{
    return [
        'type' => 'insurance',
        'number' => 'INS-100',
        'starts_on' => '2026-01-01',
        'expires_on' => '2027-06-30',
        'file' => documentsFileId(),
        ...$overrides,
    ];
}

it('lets a transport manager keep vehicle documents and show expiry on the vehicle', function () {
    documentsActor(StaffRole::TransportManager);
    $vehicleId = documentsVehicleId();

    $created = $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload([
        'expires_on' => '2026-12-30',
    ]))->assertCreated()
        ->assertJsonPath('document.type', 'insurance')
        ->assertJsonPath('document.number', 'INS-100')
        ->assertJsonPath('document.current', true)
        ->assertJsonPath('document.expiry_status', 'expiring_7');

    $documentId = $created->json('document.id');

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload([
        'type' => 'registration',
        'number' => 'REG-1',
        'expires_on' => '2026-12-20',
    ]))->assertCreated()
        ->assertJsonPath('document.expiry_status', 'expired');

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload([
        'type' => 'revenue_licence',
        'number' => 'REV-1',
        'expires_on' => '2027-01-05',
    ]))->assertCreated()
        ->assertJsonPath('document.expiry_status', 'expiring_14');

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload([
        'type' => 'emission_test',
        'number' => 'EMI-1',
        'expires_on' => '2027-01-20',
    ]))->assertCreated()
        ->assertJsonPath('document.expiry_status', 'expiring_30');

    $this->getJson('/api/v1/vehicles/'.$vehicleId.'/documents')
        ->assertOk()
        ->assertJsonCount(4, 'documents');

    $renewed = $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents/'.$documentId.'/renew', [
        'number' => 'INS-200',
        'starts_on' => '2026-12-24',
        'expires_on' => '2028-01-01',
        'file' => documentsFileId(),
    ])->assertOk()
        ->assertJsonPath('document.number', 'INS-200')
        ->assertJsonPath('document.current', true)
        ->assertJsonPath('document.expiry_status', 'ok');

    $this->getJson('/api/v1/vehicles/'.$vehicleId.'/documents')
        ->assertOk()
        ->assertJsonCount(5, 'documents');

    expect(VehicleDocument::query()->where('ulid', $documentId)->value('current'))->toBeFalse()
        ->and(VehicleDocument::query()->where('ulid', $renewed->json('document.id'))->value('current'))->toBeTrue()
        ->and(HistoryEntry::query()->where('record_type', 'vehicle_document')->where('action', 'renewed')->exists())->toBeTrue();
});

it('refuses a second current document of the same type and an expiry before the start', function () {
    documentsActor(StaffRole::TransportManager);
    $vehicleId = documentsVehicleId();

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload())->assertCreated();

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload([
        'number' => 'INS-101',
    ]))->assertStatus(409);

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload([
        'type' => 'registration',
        'starts_on' => '2026-06-01',
        'expires_on' => '2026-05-01',
    ]))->assertUnprocessable();
});

it('stops every role except the transport manager from using vehicle document routes', function (StaffRole $role) {
    documentsActor(StaffRole::TransportManager);
    $vehicleId = documentsVehicleId();
    $documentId = $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload())->json('document.id');
    $fileId = documentsFileId();

    documentsActor($role);

    $this->getJson('/api/v1/vehicles/'.$vehicleId.'/documents')->assertForbidden();
    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', [
        'type' => 'registration',
        'number' => 'REG-9',
        'starts_on' => '2026-01-01',
        'expires_on' => '2027-01-01',
        'file' => $fileId,
    ])->assertForbidden();
    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents/'.$documentId.'/renew', [
        'number' => 'INS-9',
        'starts_on' => '2026-01-01',
        'expires_on' => '2027-01-01',
        'file' => $fileId,
    ])->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::Clerk,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in for vehicle documents', function () {
    $this->getJson('/api/v1/vehicles/01JVEHICLE0000000000000001/documents')->assertUnauthorized();
});

it('refuses documents on a cancelled vehicle and renewing a previous document', function () {
    documentsActor(StaffRole::TransportManager);
    $vehicleId = documentsVehicleId();
    $documentId = $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload())
        ->json('document.id');

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents/'.$documentId.'/renew', [
        'number' => 'INS-200',
        'starts_on' => '2026-12-24',
        'expires_on' => '2028-01-01',
        'file' => documentsFileId(),
    ])->assertOk();

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents/'.$documentId.'/renew', [
        'number' => 'INS-300',
        'starts_on' => '2026-12-24',
        'expires_on' => '2029-01-01',
        'file' => documentsFileId(),
    ])->assertStatus(409);

    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/cancel', ['reason' => 'Sold'])->assertOk();

    $this->getJson('/api/v1/vehicles/'.$vehicleId.'/documents')->assertOk();
    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents', documentPayload([
        'type' => 'registration',
        'number' => 'REG-1',
    ]))->assertStatus(409);
    $this->postJson('/api/v1/vehicles/'.$vehicleId.'/documents/'.$documentId.'/renew', [
        'number' => 'INS-400',
        'starts_on' => '2026-12-24',
        'expires_on' => '2029-01-01',
        'file' => documentsFileId(),
    ])->assertStatus(409);
});

it('returns not found when the document belongs to another vehicle', function () {
    documentsActor(StaffRole::TransportManager);
    $firstId = documentsVehicleId();
    $documentId = $this->postJson('/api/v1/vehicles/'.$firstId.'/documents', documentPayload())
        ->json('document.id');

    $type = ListItem::query()->create(['list' => ListName::VehicleTypes, 'name' => 'Car', 'active' => true]);
    $group = ListItem::query()->create(['list' => ListName::VehicleGroups, 'name' => 'Kandy', 'active' => true]);
    $fuel = ListItem::query()->create(['list' => ListName::FuelTypes, 'name' => 'Petrol', 'active' => true]);
    $secondId = $this->postJson('/api/v1/vehicles', [
        'registration_number' => 'WP CAB-5678',
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 50,
        'current_mileage' => 8000,
    ])->json('vehicle.id');

    $this->postJson('/api/v1/vehicles/'.$secondId.'/documents/'.$documentId.'/renew', [
        'number' => 'INS-200',
        'starts_on' => '2026-12-24',
        'expires_on' => '2028-01-01',
        'file' => documentsFileId(),
    ])->assertNotFound();
});

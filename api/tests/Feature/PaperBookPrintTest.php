<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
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

function printActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function printPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('cover.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, driver: string}
 */
function printReadyPair(): array
{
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
        $file = test()->post('/api/v1/files', ['file' => printPdf()], ['Accept' => 'application/json'])->json('file.id');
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

    return ['vehicle' => $vehicle, 'driver' => $driver];
}

it('lets a transport manager print trips and fuel for one vehicle and date range', function () {
    printActor(StaffRole::TransportManager);
    $pair = printReadyPair();

    $this->postJson('/api/v1/trips', [
        'date' => '2026-12-24',
        'vehicle' => $pair['vehicle'],
        'driver' => $pair['driver'],
        'start_mileage' => 12000,
        'end_mileage' => 12040,
        'details' => 'Office run',
        'use' => 'official',
    ], ['Idempotency-Key' => (string) Str::ulid()])->assertCreated();

    $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-24',
        'vehicle' => $pair['vehicle'],
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
        'supplier_name' => 'City Fuel',
    ])->assertCreated();

    $response = $this->get('/api/v1/trips/print?vehicle='.$pair['vehicle'].'&from=2026-12-24&to=2026-12-24');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $pdf = $response->getContent();
    expect($pdf)->toStartWith('%PDF-1.4')
        ->and($pdf)->toContain('WP CAB-1234')
        ->and($pdf)->toContain('2026-12-24 to 2026-12-24')
        ->and($pdf)->toContain('Nimal Perera')
        ->and($pdf)->toContain('Office run')
        ->and($pdf)->toContain('Litres')
        ->and($pdf)->toContain('40.50')
        ->and($pdf)->toContain('1250.50');
});

it('lets a clerk print and marks a cancelled trip', function () {
    printActor(StaffRole::TransportManager);
    $pair = printReadyPair();
    $id = $this->postJson('/api/v1/trips', [
        'date' => '2026-12-24',
        'vehicle' => $pair['vehicle'],
        'driver' => $pair['driver'],
        'start_mileage' => 12000,
        'end_mileage' => 12040,
        'details' => 'Office run',
        'use' => 'official',
    ], ['Idempotency-Key' => (string) Str::ulid()])->json('trip.id');

    $this->postJson('/api/v1/trips/'.$id.'/cancel', ['reason' => 'Entered twice'])->assertOk();

    printActor(StaffRole::Clerk);

    $pdf = $this->get('/api/v1/trips/print?vehicle='.$pair['vehicle'].'&from=2026-12-24&to=2026-12-24')
        ->assertOk()
        ->getContent();

    expect($pdf)->toContain('Cancelled');
});

it('marks a cancelled fuel fill on the printed page', function () {
    printActor(StaffRole::TransportManager);
    $pair = printReadyPair();
    $fill = $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-24',
        'vehicle' => $pair['vehicle'],
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
        'supplier_name' => 'City Fuel',
    ])->json('fuel.id');

    $this->postJson('/api/v1/fuel/'.$fill.'/cancel', ['reason' => 'Entered twice'])->assertOk();

    $pdf = $this->get('/api/v1/trips/print?vehicle='.$pair['vehicle'].'&from=2026-12-24&to=2026-12-24')
        ->assertOk()
        ->getContent();

    expect($pdf)->toContain('40.50')
        ->and($pdf)->toContain('Cancelled');
});

it('returns not found when the vehicle is missing', function () {
    printActor(StaffRole::Clerk);

    $this->getJson('/api/v1/trips/print?vehicle='.Str::ulid().'&from=2026-12-24&to=2026-12-24')
        ->assertNotFound();
});

it('continues a long date range onto another PDF page', function () {
    printActor(StaffRole::TransportManager);
    $pair = printReadyPair();
    $start = 12000;

    for ($i = 0; $i < 50; $i++) {
        $this->postJson('/api/v1/trips', [
            'date' => '2026-12-24',
            'vehicle' => $pair['vehicle'],
            'driver' => $pair['driver'],
            'start_mileage' => $start,
            'end_mileage' => $start + 1,
            'details' => 'Trip '.$i,
            'use' => 'official',
        ], ['Idempotency-Key' => (string) Str::ulid()])->assertCreated();
        $start++;
    }

    $pdf = $this->get('/api/v1/trips/print?vehicle='.$pair['vehicle'].'&from=2026-12-24&to=2026-12-24')
        ->assertOk()
        ->getContent();

    expect($pdf)->toContain('/Count 2')
        ->and($pdf)->toContain('Trip 49');
});

it('stops every role except a clerk and a transport manager from printing', function (StaffRole $role) {
    printActor(StaffRole::TransportManager);
    $pair = printReadyPair();

    printActor($role);

    $this->getJson('/api/v1/trips/print?vehicle='.$pair['vehicle'].'&from=2026-12-24&to=2026-12-24')
        ->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in before printing', function () {
    $this->getJson('/api/v1/trips/print?vehicle=missing&from=2026-12-24&to=2026-12-24')
        ->assertUnauthorized();
});

it('refuses a print without a vehicle or a date range', function () {
    printActor(StaffRole::Clerk);

    $this->getJson('/api/v1/trips/print')->assertUnprocessable();
    $this->getJson('/api/v1/trips/print?vehicle=missing&from=2026-12-25&to=2026-12-24')->assertUnprocessable();
});

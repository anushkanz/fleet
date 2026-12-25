<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Jobs\Models\Job;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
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

function jobsActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function jobsPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('cover.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, driver: string}
 */
function jobsReadyPair(string $registration = 'WP CAB-1234', string $licenceExpiry = '2027-06-30'): array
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
        'registration_number' => $registration,
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 70,
        'current_mileage' => 12000,
    ])->json('vehicle.id');

    foreach (['insurance' => 'INS-100', 'revenue_licence' => 'REV-100'] as $documentType => $number) {
        $file = test()->post('/api/v1/files', ['file' => jobsPdf()], ['Accept' => 'application/json'])->json('file.id');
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
        'licence_expiry' => $licenceExpiry,
    ])->json('driver.id');

    return ['vehicle' => $vehicle, 'driver' => $driver];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function jobPayload(array $pair, array $overrides = []): array
{
    return [
        'purpose' => 'Office run',
        'destination' => 'Kandy',
        'planned_start' => '2026-12-25T08:00:00+05:30',
        'planned_end' => '2026-12-25T12:00:00+05:30',
        'vehicle' => $pair['vehicle'],
        'driver' => $pair['driver'],
        ...$overrides,
    ];
}

it('lets a transport manager create, change and cancel a job', function () {
    jobsActor(StaffRole::TransportManager);
    $pair = jobsReadyPair();

    $created = $this->postJson('/api/v1/jobs', jobPayload($pair))
        ->assertCreated()
        ->assertJsonPath('job.purpose', 'Office run')
        ->assertJsonPath('job.destination', 'Kandy')
        ->assertJsonPath('job.vehicle.id', $pair['vehicle'])
        ->assertJsonPath('job.driver.id', $pair['driver'])
        ->assertJsonPath('job.cancelled', false);

    $id = $created->json('job.id');

    $this->getJson('/api/v1/jobs')->assertOk()->assertJsonPath('jobs.0.id', $id);
    $this->getJson('/api/v1/jobs/'.$id)->assertOk()->assertJsonPath('job.id', $id);

    $this->patchJson('/api/v1/jobs/'.$id, jobPayload($pair, [
        'destination' => 'Galle',
        'planned_end' => '2026-12-25T13:00:00+05:30',
    ]))->assertOk()->assertJsonPath('job.destination', 'Galle');

    $this->postJson('/api/v1/jobs/'.$id.'/cancel', ['reason' => 'Trip called off'])
        ->assertOk()
        ->assertJsonPath('job.cancelled', true)
        ->assertJsonPath('job.cancellation_reason', 'Trip called off');

    expect(HistoryEntry::query()->where('record_type', 'job')->where('record_id', $id)->count())->toBe(3);
});

it('blocks under repair, expired documents, expired licences and overlapping bookings', function () {
    jobsActor(StaffRole::TransportManager);
    $pair = jobsReadyPair();

    $this->postJson('/api/v1/jobs', jobPayload($pair))->assertCreated();

    $this->postJson('/api/v1/jobs', jobPayload($pair, [
        'planned_start' => '2026-12-25T11:00:00+05:30',
        'planned_end' => '2026-12-25T14:00:00+05:30',
    ]))->assertStatus(409)->assertJsonPath('message', 'This vehicle is already booked.');

    $this->postJson('/api/v1/jobs', jobPayload($pair, [
        'planned_start' => '2026-12-25T12:00:00+05:30',
        'planned_end' => '2026-12-25T15:00:00+05:30',
    ]))->assertCreated();

    $otherVehicle = jobsReadyPair('WP CAB-1212');
    $this->postJson('/api/v1/jobs', jobPayload([
        'vehicle' => $otherVehicle['vehicle'],
        'driver' => $pair['driver'],
    ], [
        'planned_start' => '2026-12-25T11:00:00+05:30',
        'planned_end' => '2026-12-25T14:00:00+05:30',
    ]))->assertStatus(409)->assertJsonPath('message', 'This driver is already booked.');

    $repair = jobsReadyPair('WP CAB-9999');
    $this->patchJson('/api/v1/vehicles/'.$repair['vehicle'], [
        'registration_number' => 'WP CAB-9999',
        'vehicle_type' => ListItem::query()->where('list', ListName::VehicleTypes)->value('ulid'),
        'vehicle_group' => ListItem::query()->where('list', ListName::VehicleGroups)->value('ulid'),
        'fuel_type' => ListItem::query()->where('list', ListName::FuelTypes)->value('ulid'),
        'ownership' => 'Organisation',
        'status' => 'under_repair',
        'tank_size' => 70,
        'current_mileage' => 12000,
    ])->assertOk();
    $this->postJson('/api/v1/jobs', jobPayload($repair))->assertStatus(409)
        ->assertJsonPath('message', 'This vehicle is under repair.');

    $expiredDocs = jobsReadyPair('WP CAB-8888');
    $file = $this->post('/api/v1/files', ['file' => jobsPdf()], ['Accept' => 'application/json'])->json('file.id');
    $documentId = collect($this->getJson('/api/v1/vehicles/'.$expiredDocs['vehicle'].'/documents')->json('documents'))
        ->firstWhere('type', 'insurance')['id'];
    $this->postJson('/api/v1/vehicles/'.$expiredDocs['vehicle'].'/documents/'.$documentId.'/renew', [
        'number' => 'INS-OLD',
        'starts_on' => '2025-01-01',
        'expires_on' => '2026-12-23',
        'file' => $file,
    ])->assertOk();
    $this->postJson('/api/v1/jobs', jobPayload($expiredDocs))->assertStatus(409)
        ->assertJsonPath('message', 'This vehicle has expired insurance.');

    $expiredRevenue = jobsReadyPair('WP CAB-8889');
    $revenueFile = $this->post('/api/v1/files', ['file' => jobsPdf()], ['Accept' => 'application/json'])->json('file.id');
    $revenueId = collect($this->getJson('/api/v1/vehicles/'.$expiredRevenue['vehicle'].'/documents')->json('documents'))
        ->firstWhere('type', 'revenue_licence')['id'];
    $this->postJson('/api/v1/vehicles/'.$expiredRevenue['vehicle'].'/documents/'.$revenueId.'/renew', [
        'number' => 'REV-OLD',
        'starts_on' => '2025-01-01',
        'expires_on' => '2026-12-23',
        'file' => $revenueFile,
    ])->assertOk();
    $this->postJson('/api/v1/jobs', jobPayload($expiredRevenue))->assertStatus(409)
        ->assertJsonPath('message', 'This vehicle has an expired revenue licence.');

    $expiredLicence = jobsReadyPair('WP CAB-7777', '2026-12-23');
    $this->postJson('/api/v1/jobs', jobPayload($expiredLicence))->assertStatus(409)
        ->assertJsonPath('message', 'This driver has an expired licence.');

    $onLeave = jobsReadyPair('WP CAB-7778');
    $this->postJson('/api/v1/drivers/'.$onLeave['driver'].'/not-working')->assertOk();
    $this->postJson('/api/v1/jobs', jobPayload($onLeave))->assertStatus(409)
        ->assertJsonPath('message', 'This driver is on leave or not working.');
    $this->postJson('/api/v1/drivers/'.$onLeave['driver'].'/working')->assertOk();
    $this->postJson('/api/v1/jobs', jobPayload($onLeave))->assertCreated();

    $validToday = jobsReadyPair('WP CAB-6666', '2026-12-24');
    $this->postJson('/api/v1/jobs', jobPayload($validToday))->assertCreated();
});

it('asks the transport manager to confirm warnings for missing documents, disposal and cancelled records', function () {
    jobsActor(StaffRole::TransportManager);

    $type = ListItem::query()->create(['list' => ListName::VehicleTypes, 'name' => 'Van', 'active' => true]);
    $group = ListItem::query()->create(['list' => ListName::VehicleGroups, 'name' => 'Colombo', 'active' => true]);
    $fuel = ListItem::query()->create(['list' => ListName::FuelTypes, 'name' => 'Diesel', 'active' => true]);
    $vehicle = $this->postJson('/api/v1/vehicles', [
        'registration_number' => 'WP CAB-5555',
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 70,
        'current_mileage' => 12000,
    ])->json('vehicle.id');
    $driver = $this->postJson('/api/v1/drivers', [
        'name' => 'Nimal Perera',
        'contact_details' => '077 000 0000',
        'licence_number' => 'B1234567',
        'licence_classes' => ['B'],
        'licence_expiry' => '2027-06-30',
    ])->json('driver.id');
    $pair = ['vehicle' => $vehicle, 'driver' => $driver];

    $this->postJson('/api/v1/jobs', jobPayload($pair))
        ->assertStatus(409)
        ->assertJsonPath('message', 'Confirm these warnings to assign.')
        ->assertJsonPath('errors.warnings.0', 'This vehicle has no current insurance.');

    $this->postJson('/api/v1/jobs', jobPayload($pair, ['confirm_warnings' => true]))
        ->assertCreated()
        ->assertJsonPath('job.warnings_confirmed', true);

    $disposed = jobsReadyPair('WP CAB-4444');
    $this->patchJson('/api/v1/vehicles/'.$disposed['vehicle'], [
        'registration_number' => 'WP CAB-4444',
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'status' => 'disposed',
        'tank_size' => 70,
        'current_mileage' => 12000,
    ])->assertOk();
    $this->postJson('/api/v1/jobs', jobPayload($disposed))->assertStatus(409)
        ->assertJsonPath('errors.warnings.0', 'This vehicle is disposed.');
    $this->postJson('/api/v1/jobs', jobPayload($disposed, ['confirm_warnings' => true]))->assertCreated();

    $cancelled = jobsReadyPair('WP CAB-3333');
    $this->postJson('/api/v1/vehicles/'.$cancelled['vehicle'].'/cancel', ['reason' => 'Sold'])->assertOk();
    $this->postJson('/api/v1/drivers/'.$cancelled['driver'].'/cancel', ['reason' => 'Left'])->assertOk();
    $this->postJson('/api/v1/jobs', jobPayload($cancelled))->assertStatus(409);
    $this->postJson('/api/v1/jobs', jobPayload($cancelled, ['confirm_warnings' => true]))->assertCreated();
});

it('stops every role except the transport manager from using job routes', function (StaffRole $role) {
    jobsActor(StaffRole::TransportManager);
    $pair = jobsReadyPair();
    $id = $this->postJson('/api/v1/jobs', jobPayload($pair))->json('job.id');

    jobsActor($role);

    $this->getJson('/api/v1/jobs')->assertForbidden();
    $this->postJson('/api/v1/jobs', jobPayload($pair, [
        'planned_start' => '2026-12-26T08:00:00+05:30',
        'planned_end' => '2026-12-26T12:00:00+05:30',
    ]))->assertForbidden();
    $this->getJson('/api/v1/jobs/'.$id)->assertForbidden();
    $this->patchJson('/api/v1/jobs/'.$id, jobPayload($pair))->assertForbidden();
    $this->postJson('/api/v1/jobs/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('lets a clerk read jobs and stops them assigning jobs', function () {
    jobsActor(StaffRole::TransportManager);
    $pair = jobsReadyPair();
    $id = $this->postJson('/api/v1/jobs', jobPayload($pair))->json('job.id');

    jobsActor(StaffRole::Clerk);

    $this->getJson('/api/v1/jobs')->assertOk()->assertJsonPath('jobs.0.id', $id);
    $this->getJson('/api/v1/jobs/'.$id)->assertOk()->assertJsonPath('job.id', $id);
    $this->postJson('/api/v1/jobs', jobPayload($pair, [
        'planned_start' => '2026-12-26T08:00:00+05:30',
        'planned_end' => '2026-12-26T12:00:00+05:30',
    ]))->assertForbidden();
    $this->patchJson('/api/v1/jobs/'.$id, jobPayload($pair))->assertForbidden();
    $this->postJson('/api/v1/jobs/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
});

it('asks a signed-out visitor to sign in for jobs', function () {
    $this->getJson('/api/v1/jobs')->assertUnauthorized();
    $this->postJson('/api/v1/jobs', [])->assertUnauthorized();
});

it('keeps the database from double-booking a vehicle', function () {
    jobsActor(StaffRole::TransportManager);
    $pair = jobsReadyPair();
    $this->postJson('/api/v1/jobs', jobPayload($pair))->assertCreated();

    $vehicleId = Job::query()->firstOrFail()->vehicle_id;
    $driverId = Job::query()->firstOrFail()->driver_id;

    expect(fn () => Job::query()->create([
        'purpose' => 'Race',
        'destination' => 'Kandy',
        'planned_start' => '2026-12-25 03:00:00+00',
        'planned_end' => '2026-12-25 07:00:00+00',
        'vehicle_id' => $vehicleId,
        'driver_id' => $driverId,
    ]))->toThrow(QueryException::class);
});

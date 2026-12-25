<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Trips\Models\Trip;
use App\Modules\Vehicles\Models\Vehicle;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Colombo'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function tripsActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function tripsPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('cover.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, driver: string}
 */
function tripsReadyPair(string $registration = 'WP CAB-1234'): array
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
        $file = test()->post('/api/v1/files', ['file' => tripsPdf()], ['Accept' => 'application/json'])->json('file.id');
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

/**
 * @param  array{vehicle: string, driver: string}  $pair
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function tripPayload(array $pair, array $overrides = []): array
{
    return [
        'date' => '2026-12-24',
        'vehicle' => $pair['vehicle'],
        'driver' => $pair['driver'],
        'start_mileage' => 12000,
        'end_mileage' => 12040,
        'details' => 'Office run',
        'use' => 'official',
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $payload
 */
function postTrip(array $payload, ?string $key = null): TestResponse
{
    return test()->postJson('/api/v1/trips', $payload, [
        'Idempotency-Key' => $key ?? (string) Str::ulid(),
    ]);
}

it('lets a transport manager create, list, correct and cancel a trip', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();

    $created = postTrip(tripPayload($pair))
        ->assertCreated()
        ->assertJsonPath('trip.date', '2026-12-24')
        ->assertJsonPath('trip.vehicle.id', $pair['vehicle'])
        ->assertJsonPath('trip.driver.id', $pair['driver'])
        ->assertJsonPath('trip.start_mileage', 12000)
        ->assertJsonPath('trip.end_mileage', 12040)
        ->assertJsonPath('trip.details', 'Office run')
        ->assertJsonPath('trip.use', 'official')
        ->assertJsonPath('trip.job', null)
        ->assertJsonPath('trip.photo', null)
        ->assertJsonPath('trip.reviewed', false)
        ->assertJsonPath('trip.needs_review', true)
        ->assertJsonPath('trip.cancelled', false);

    $id = $created->json('trip.id');

    $this->getJson('/api/v1/trips')->assertOk()->assertJsonPath('trips.0.id', $id);
    $this->getJson('/api/v1/trips/'.$id)->assertOk()->assertJsonPath('trip.id', $id);

    $this->patchJson('/api/v1/trips/'.$id, tripPayload($pair, [
        'details' => 'Corrected run',
        'use' => 'private',
        'end_mileage' => 12050,
    ]))->assertOk()
        ->assertJsonPath('trip.details', 'Corrected run')
        ->assertJsonPath('trip.use', 'private')
        ->assertJsonPath('trip.end_mileage', 12050);

    $this->postJson('/api/v1/trips/'.$id.'/cancel', ['reason' => 'Entered twice'])
        ->assertOk()
        ->assertJsonPath('trip.cancelled', true)
        ->assertJsonPath('trip.cancellation_reason', 'Entered twice');

    $this->patchJson('/api/v1/trips/'.$id, tripPayload($pair))->assertStatus(409);
    expect(HistoryEntry::query()->where('record_type', 'trip')->pluck('action')->all())
        ->toBe(['created', 'updated', 'cancelled']);
});

it('lets a clerk list, create and correct trips', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();
    tripsActor(StaffRole::Clerk);

    $id = postTrip(tripPayload($pair, ['use' => 'private']))
        ->assertCreated()
        ->assertJsonPath('trip.use', 'private')
        ->json('trip.id');

    $this->getJson('/api/v1/trips')->assertOk()->assertJsonPath('trips.0.id', $id);
    $this->patchJson('/api/v1/trips/'.$id, tripPayload($pair, ['end_mileage' => 12045]))
        ->assertOk()
        ->assertJsonPath('trip.end_mileage', 12045);
});

it('stops every role except a clerk and a transport manager from using trip routes', function (StaffRole $role) {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();
    $id = postTrip(tripPayload($pair))->json('trip.id');

    tripsActor($role);

    $this->getJson('/api/v1/trips')->assertForbidden();
    postTrip(tripPayload($pair, ['start_mileage' => 12040, 'end_mileage' => 12080]))->assertForbidden();
    $this->getJson('/api/v1/trips/'.$id)->assertForbidden();
    $this->patchJson('/api/v1/trips/'.$id, tripPayload($pair))->assertForbidden();
    $this->postJson('/api/v1/trips/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
    $this->postJson('/api/v1/trips/'.$id.'/review')->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in for trips', function () {
    $this->getJson('/api/v1/trips')->assertUnauthorized();
    $this->postJson('/api/v1/trips', [])->assertUnauthorized();
});

it('refuses end mileage lower than start mileage', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();

    postTrip(tripPayload($pair, ['start_mileage' => 12040, 'end_mileage' => 12000]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.end_mileage.0', 'End mileage cannot be lower than start mileage.');
});

it('requires the first trip to start at the vehicle current mileage or give a reason', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();

    postTrip(tripPayload($pair, ['start_mileage' => 9000, 'end_mileage' => 9040]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.start_mileage.0', 'Start mileage must equal the vehicle current mileage, or give a mismatch reason.');

    postTrip(tripPayload($pair, [
        'start_mileage' => 9000,
        'end_mileage' => 9040,
        'mismatch_reason' => 'replaced_meter',
    ]))->assertCreated()->assertJsonPath('trip.mismatch_reason', 'replaced_meter');

    postTrip(tripPayload($pair, [
        'date' => '2026-12-25',
        'start_mileage' => 9100,
        'end_mileage' => 9120,
    ]))->assertUnprocessable()
        ->assertJsonPath('errors.start_mileage.0', 'Start mileage must equal the last end mileage, or give a mismatch reason.');

    postTrip(tripPayload($pair, [
        'date' => '2026-12-25',
        'start_mileage' => 9100,
        'end_mileage' => 9120,
        'mismatch_reason' => 'missing_page',
    ]))->assertCreated()->assertJsonPath('trip.mismatch_reason', 'missing_page');

    postTrip(tripPayload($pair, [
        'date' => '2026-12-26',
        'start_mileage' => 9120,
        'end_mileage' => 9150,
        'mismatch_reason' => 'guessed',
    ]))->assertUnprocessable();
});

it('returns the first saved trip when the same Idempotency-Key is retried', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();
    $payload = tripPayload($pair);

    $first = postTrip($payload, 'trip-save-1')->assertCreated();
    $second = postTrip($payload, 'trip-save-1')->assertOk();

    expect($second->json('trip.id'))->toBe($first->json('trip.id'))
        ->and(Trip::query()->count())->toBe(1);

    postTrip(tripPayload($pair, ['details' => 'Different']), 'trip-save-1')->assertStatus(409);
    $this->postJson('/api/v1/trips', $payload)->assertUnprocessable();
});

it('sets the vehicle current mileage to the latest trip end mileage', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();

    postTrip(tripPayload($pair, ['start_mileage' => 12000, 'end_mileage' => 12040]))->assertCreated();
    expect(Vehicle::query()->where('ulid', $pair['vehicle'])->value('current_mileage'))->toBe(12040);

    postTrip(tripPayload($pair, [
        'date' => '2026-12-23',
        'start_mileage' => 11900,
        'end_mileage' => 12000,
    ]))->assertCreated();
    expect(Vehicle::query()->where('ulid', $pair['vehicle'])->value('current_mileage'))->toBe(12040);
});

it('rechecks the next trip when an old trip is corrected', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();

    $first = postTrip(tripPayload($pair, ['start_mileage' => 12000, 'end_mileage' => 12040]))->json('trip.id');
    postTrip(tripPayload($pair, [
        'date' => '2026-12-25',
        'start_mileage' => 12040,
        'end_mileage' => 12080,
    ]))->assertCreated();

    $this->patchJson('/api/v1/trips/'.$first, tripPayload($pair, [
        'start_mileage' => 12000,
        'end_mileage' => 12050,
    ]))->assertUnprocessable();

    $this->patchJson('/api/v1/trips/'.$first, tripPayload($pair, [
        'start_mileage' => 12000,
        'end_mileage' => 12040,
        'details' => 'Still matches',
    ]))->assertOk();
});

it('attaches an optional job even when the job uses another vehicle and driver', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();
    $other = tripsReadyPair('WP CAB-9999');
    $job = $this->postJson('/api/v1/jobs', [
        'purpose' => 'Office run',
        'destination' => 'Kandy',
        'planned_start' => '2026-12-25T08:00:00+05:30',
        'planned_end' => '2026-12-25T12:00:00+05:30',
        'vehicle' => $other['vehicle'],
        'driver' => $other['driver'],
    ])->assertCreated()->json('job.id');

    postTrip(tripPayload($pair, ['job' => $job]))
        ->assertCreated()
        ->assertJsonPath('trip.job.id', $job)
        ->assertJsonPath('trip.vehicle.id', $pair['vehicle']);
});

it('keeps the database from storing end mileage below start mileage', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();
    postTrip(tripPayload($pair))->assertCreated();

    $trip = Trip::query()->firstOrFail();

    expect(fn () => $trip->forceFill(['end_mileage' => 1])->save())->toThrow(QueryException::class);
});

it('keeps a page photo as evidence on the trip', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();
    $photo = $this->post('/api/v1/files', ['file' => tripsPdf()], ['Accept' => 'application/json'])
        ->assertCreated()
        ->json('file.id');

    postTrip(tripPayload($pair, ['photo' => $photo]))
        ->assertCreated()
        ->assertJsonPath('trip.photo.id', $photo)
        ->assertJsonPath('trip.photo.original_name', 'cover.pdf');
});

it('lets a transport manager review a trip and then stops a clerk correcting it', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();
    $id = postTrip(tripPayload($pair))->json('trip.id');

    tripsActor(StaffRole::Clerk);
    $this->postJson('/api/v1/trips/'.$id.'/review')->assertForbidden();
    $this->patchJson('/api/v1/trips/'.$id, tripPayload($pair, ['details' => 'Clerk still correcting']))
        ->assertOk();

    tripsActor(StaffRole::TransportManager);
    $this->postJson('/api/v1/trips/'.$id.'/review')
        ->assertOk()
        ->assertJsonPath('trip.reviewed', true)
        ->assertJsonPath('trip.needs_review', false);

    $this->postJson('/api/v1/trips/'.$id.'/review')->assertStatus(409);

    $this->patchJson('/api/v1/trips/'.$id, tripPayload($pair, ['details' => 'Manager correction']))
        ->assertOk()
        ->assertJsonPath('trip.details', 'Manager correction');

    tripsActor(StaffRole::Clerk);
    $this->patchJson('/api/v1/trips/'.$id, tripPayload($pair, ['details' => 'Too late']))
        ->assertStatus(409);
    $this->postJson('/api/v1/trips/'.$id.'/cancel', ['reason' => 'Too late'])->assertStatus(409);

    expect(HistoryEntry::query()->where('record_type', 'trip')->pluck('action')->all())
        ->toBe(['created', 'updated', 'reviewed', 'updated']);
});

it('lets a clerk attach a photo they uploaded', function () {
    tripsActor(StaffRole::TransportManager);
    $pair = tripsReadyPair();
    tripsActor(StaffRole::Clerk);
    $photo = $this->post('/api/v1/files', ['file' => tripsPdf()], ['Accept' => 'application/json'])
        ->assertCreated()
        ->json('file.id');

    postTrip(tripPayload($pair, ['photo' => $photo]))
        ->assertCreated()
        ->assertJsonPath('trip.photo.id', $photo);
});

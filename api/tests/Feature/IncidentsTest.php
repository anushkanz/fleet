<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Expenses\Models\Expense;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Incidents\Models\Incident;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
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

function incidentActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function incidentPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('fine.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, driver: string, photo: string, file: string}
 */
function incidentReady(): array
{
    $manager = incidentActor(StaffRole::TransportManager);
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
    $driver = test()->postJson('/api/v1/drivers', [
        'name' => 'Nimal Perera',
        'contact_details' => '077 000 0000',
        'licence_number' => 'B1234567',
        'licence_classes' => ['B'],
        'licence_expiry' => '2027-06-30',
    ])->json('driver.id');
    Sanctum::actingAs($manager);
    $photo = test()->post('/api/v1/files', ['file' => incidentPdf()], ['Accept' => 'application/json'])->json('file.id');
    $file = test()->post('/api/v1/files', ['file' => incidentPdf()], ['Accept' => 'application/json'])->json('file.id');

    return [
        'vehicle' => $vehicle,
        'driver' => $driver,
        'photo' => $photo,
        'file' => $file,
    ];
}

/**
 * @param  array{vehicle: string, driver: string, photo: string, file: string}  $ready
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function incidentPayload(array $ready, array $overrides = []): array
{
    return [
        'date' => '2026-12-24',
        'vehicle' => $ready['vehicle'],
        'driver' => $ready['driver'],
        'place' => 'Galle Road',
        'description' => 'Minor bump',
        'police_station' => 'Colombo Fort',
        'files' => [$ready['file']],
        ...$overrides,
    ];
}

it('lets a clerk and a transport manager record an incident with a fine, a claim, both, or neither', function (StaffRole $role) {
    $ready = incidentReady();
    incidentActor($role);

    $this->postJson('/api/v1/incidents', incidentPayload($ready))
        ->assertCreated()
        ->assertJsonPath('incident.fine', null)
        ->assertJsonPath('incident.claim', null);

    $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'claim' => true,
        'description' => 'Claim only',
    ]))
        ->assertCreated()
        ->assertJsonPath('incident.claim.status', 'open')
        ->assertJsonPath('incident.fine', null);

    $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'description' => 'Fine only',
        'fine' => [
            'amount' => 250000,
            'issued_by' => 'police',
            'photo' => $ready['photo'],
        ],
    ]))
        ->assertCreated()
        ->assertJsonPath('incident.fine.status', 'open')
        ->assertJsonPath('incident.fine.supplier.name', 'Police')
        ->assertJsonPath('incident.fine.expense.amount', 0)
        ->assertJsonPath('incident.claim', null);

    $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'description' => 'Fine and claim',
        'claim' => true,
        'fine' => [
            'amount' => 150000,
            'issued_by' => 'court',
            'photo' => $ready['photo'],
        ],
    ]))
        ->assertCreated()
        ->assertJsonPath('incident.fine.supplier.name', 'Court')
        ->assertJsonPath('incident.claim.status', 'open');
})->with([StaffRole::TransportManager, StaffRole::Clerk]);

it('uses another party as the fine supplier and updates the expense when the fine is paid', function () {
    $ready = incidentReady();
    incidentActor(StaffRole::TransportManager);

    $incident = $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'fine' => [
            'amount' => 250000,
            'issued_by' => 'other',
            'photo' => $ready['photo'],
            'supplier_name' => 'City Council',
        ],
    ]))
        ->assertCreated()
        ->assertJsonPath('incident.fine.supplier.name', 'City Council')
        ->json('incident.id');

    $this->postJson('/api/v1/incidents/'.$incident.'/fine/pay')
        ->assertOk()
        ->assertJsonPath('incident.fine.status', 'paid')
        ->assertJsonPath('incident.fine.expense.amount', 250000);

    $expense = Expense::query()
        ->with('category')
        ->where('ulid', $this->getJson('/api/v1/incidents/'.$incident)->json('incident.fine.expense.id'))
        ->firstOrFail();
    expect($expense->amount_cents)->toBe(250000)
        ->and($expense->category->name)->toBe('Fine');
});

it('moves a fine through court and can close it without payment', function () {
    $ready = incidentReady();
    incidentActor(StaffRole::Clerk);

    $incident = $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'fine' => [
            'amount' => 180000,
            'issued_by' => 'police',
            'photo' => $ready['photo'],
        ],
    ]))->json('incident.id');

    $this->postJson('/api/v1/incidents/'.$incident.'/fine/court')
        ->assertOk()
        ->assertJsonPath('incident.fine.status', 'court_appearance_needed');

    $this->postJson('/api/v1/incidents/'.$incident.'/fine/close', [
        'details' => 'Ruling said no payment.',
    ])
        ->assertOk()
        ->assertJsonPath('incident.fine.status', 'closed_without_payment')
        ->assertJsonPath('incident.fine.close_details', 'Ruling said no payment.')
        ->assertJsonPath('incident.fine.expense.amount', 0);
});

it('moves a claim from open to claimed then got paid, and refuses only after claimed', function () {
    $ready = incidentReady();
    incidentActor(StaffRole::TransportManager);

    $incident = $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'claim' => true,
    ]))->json('incident.id');

    $this->postJson('/api/v1/incidents/'.$incident.'/claim/refuse')->assertStatus(409);
    $this->postJson('/api/v1/incidents/'.$incident.'/claim/claimed')
        ->assertOk()
        ->assertJsonPath('incident.claim.status', 'claimed');
    $this->postJson('/api/v1/incidents/'.$incident.'/claim/paid')
        ->assertOk()
        ->assertJsonPath('incident.claim.status', 'got_paid');

    $second = $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'claim' => true,
        'description' => 'Second claim',
    ]))->json('incident.id');
    $this->postJson('/api/v1/incidents/'.$second.'/claim/claimed')->assertOk();
    $this->postJson('/api/v1/incidents/'.$second.'/claim/refuse')
        ->assertOk()
        ->assertJsonPath('incident.claim.status', 'refused');
});

it('shows incidents on the vehicle list and on the driver report', function () {
    $ready = incidentReady();
    incidentActor(StaffRole::TransportManager);

    $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'claim' => true,
        'fine' => [
            'amount' => 250000,
            'issued_by' => 'police',
            'photo' => $ready['photo'],
        ],
    ]))->assertCreated();

    $this->getJson('/api/v1/incidents?vehicle='.$ready['vehicle'])
        ->assertOk()
        ->assertJsonPath('incidents.0.vehicle.id', $ready['vehicle']);

    $this->getJson('/api/v1/reports/drivers?from=2026-12-24&to=2026-12-24')
        ->assertOk()
        ->assertJsonPath('report.drivers.0.entries.incidents.0.place', 'Galle Road')
        ->assertJsonPath('report.drivers.0.entries.incidents.0.fine_status', 'open')
        ->assertJsonPath('report.drivers.0.entries.incidents.0.claim_status', 'open');

    incidentActor(StaffRole::SeniorManager);
    $this->getJson('/api/v1/reports/drivers?from=2026-12-24&to=2026-12-24')
        ->assertOk()
        ->assertJsonPath('report.drivers.0.entries.incidents.0.description', 'Minor bump');
});

it('cancels an incident with a reason, cancels the fine expense, and never deletes the record', function () {
    $ready = incidentReady();
    incidentActor(StaffRole::TransportManager);

    $created = $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'fine' => [
            'amount' => 250000,
            'issued_by' => 'police',
            'photo' => $ready['photo'],
        ],
    ]))->json('incident');

    $this->postJson('/api/v1/incidents/'.$created['id'].'/cancel', ['reason' => 'Entered twice'])
        ->assertOk()
        ->assertJsonPath('incident.cancelled', true);

    $this->deleteJson('/api/v1/incidents/'.$created['id'])->assertStatus(405);

    $expense = Expense::query()->where('ulid', $created['fine']['expense']['id'])->firstOrFail();
    expect(Incident::query()->where('ulid', $created['id'])->exists())->toBeTrue()
        ->and($expense->cancelled_at)->not->toBeNull()
        ->and(HistoryEntry::query()->where('record_type', 'incident')->pluck('action')->all())
        ->toContain('cancelled');

    $this->postJson('/api/v1/expenses/'.$created['fine']['expense']['id'].'/cancel', ['reason' => 'No'])
        ->assertStatus(409);
});

it('refuses a standalone expense of amount 0 and still allows a fine expense of 0', function () {
    $ready = incidentReady();
    incidentActor(StaffRole::TransportManager);
    $category = ListItem::query()->create(['list' => ListName::ExpenseCategories, 'name' => 'Parking', 'active' => true]);
    $supplier = ListItem::query()->create(['list' => ListName::Suppliers, 'name' => 'City Fuel', 'active' => true]);

    $this->postJson('/api/v1/expenses', [
        'date' => '2026-12-24',
        'vehicle' => $ready['vehicle'],
        'category' => $category->ulid,
        'description' => 'Parking',
        'amount' => 0,
        'supplier' => $supplier->ulid,
    ])->assertUnprocessable();

    $this->postJson('/api/v1/incidents', incidentPayload($ready, [
        'fine' => [
            'amount' => 10000,
            'issued_by' => 'police',
            'photo' => $ready['photo'],
        ],
    ]))
        ->assertCreated()
        ->assertJsonPath('incident.fine.expense.amount', 0);
});

it('stops every role except a clerk and a transport manager from using incident routes', function (StaffRole $role) {
    $ready = incidentReady();
    incidentActor(StaffRole::TransportManager);
    $incident = $this->postJson('/api/v1/incidents', incidentPayload($ready))->json('incident.id');

    incidentActor($role);
    $this->getJson('/api/v1/incidents')->assertForbidden();
    $this->postJson('/api/v1/incidents', incidentPayload($ready))->assertForbidden();
    $this->getJson('/api/v1/incidents/'.$incident)->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in for incident routes', function () {
    $this->getJson('/api/v1/incidents')->assertUnauthorized();
    $this->postJson('/api/v1/incidents', [])->assertUnauthorized();
});

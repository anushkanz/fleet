<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Repairs\Models\Repair;
use App\Modules\Vehicles\Models\Vehicle;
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

function repairActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function repairPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('garage.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, garage: string, category: string, supplier: string}
 */
function repairReady(): array
{
    $manager = repairActor(StaffRole::TransportManager);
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

    repairActor(StaffRole::Administrator);
    $garage = test()->postJson('/api/v1/lists/garages', ['name' => 'Harbour Garage'])->json('item.id');
    $category = test()->postJson('/api/v1/lists/expense-categories', ['name' => 'Repairs'])->json('item.id');
    $supplier = test()->postJson('/api/v1/lists/suppliers', ['name' => 'Harbour Garage'])->json('item.id');

    Sanctum::actingAs($manager);

    return [
        'vehicle' => $vehicle,
        'garage' => $garage,
        'category' => $category,
        'supplier' => $supplier,
    ];
}

/**
 * @param  array{vehicle: string, garage: string}  $ready
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function repairPayload(array $ready, array $overrides = []): array
{
    return [
        'vehicle' => $ready['vehicle'],
        'garage' => $ready['garage'],
        'started_on' => '2026-12-24',
        'work_done' => 'Brake pads',
        'parts' => 'Front pads',
        ...$overrides,
    ];
}

it('opens a repair, marks the vehicle under repair, and blocks assignment', function () {
    $ready = repairReady();
    repairActor(StaffRole::TransportManager);

    $created = $this->postJson('/api/v1/repairs', repairPayload($ready))
        ->assertCreated()
        ->assertJsonPath('repair.open', true)
        ->assertJsonPath('repair.vehicle.status', 'under_repair')
        ->assertJsonPath('repair.work_done', 'Brake pads')
        ->assertJsonPath('repair.parts', 'Front pads');

    $this->getJson('/api/v1/vehicles/'.$ready['vehicle'])
        ->assertOk()
        ->assertJsonPath('vehicle.status', 'under_repair');

    $this->postJson('/api/v1/repairs', repairPayload($ready, ['work_done' => 'Second']))
        ->assertConflict();

    expect($created->json('repair.id'))->not->toBeEmpty();
});

it('closes a repair with an end date and sets the vehicle available', function () {
    $ready = repairReady();
    repairActor(StaffRole::Clerk);
    $id = $this->postJson('/api/v1/repairs', repairPayload($ready))->json('repair.id');

    $this->postJson('/api/v1/repairs/'.$id.'/close', ['ended_on' => '2026-12-25'])
        ->assertOk()
        ->assertJsonPath('repair.closed', true)
        ->assertJsonPath('repair.ended_on', '2026-12-25')
        ->assertJsonPath('repair.vehicle.status', 'available');

    $this->getJson('/api/v1/vehicles/'.$ready['vehicle'])
        ->assertOk()
        ->assertJsonPath('vehicle.status', 'available');
});

it('links a garage bill invoice to the repair and its expenses', function () {
    $ready = repairReady();
    repairActor(StaffRole::Clerk);
    $repair = $this->postJson('/api/v1/repairs', repairPayload($ready))->json('repair.id');
    $file = $this->post('/api/v1/files', ['file' => repairPdf()], ['Accept' => 'application/json'])->json('file.id');

    $invoice = $this->postJson('/api/v1/invoices', [
        'supplier' => $ready['supplier'],
        'number' => 'GAR-1',
        'date' => '2026-12-24',
        'total' => 45000,
        'file' => $file,
        'repair' => $repair,
        'lines' => [
            [
                'vehicle' => $ready['vehicle'],
                'category' => $ready['category'],
                'description' => 'Brake pads',
                'amount' => 45000,
            ],
        ],
    ])->assertCreated()->json('invoice.id');

    $this->getJson('/api/v1/repairs/'.$repair)
        ->assertOk()
        ->assertJsonPath('repair.invoices.0.id', $invoice);

    $this->getJson('/api/v1/invoices/'.$invoice)
        ->assertOk()
        ->assertJsonPath('invoice.repair.id', $repair);

    $this->getJson('/api/v1/expenses')
        ->assertOk()
        ->assertJsonPath('expenses.0.invoice.id', $invoice);
});

it('cancels a repair with a reason and never deletes it', function () {
    $ready = repairReady();
    repairActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/repairs', repairPayload($ready))->json('repair.id');

    $this->postJson('/api/v1/repairs/'.$id.'/cancel', ['reason' => 'Entered twice'])
        ->assertOk()
        ->assertJsonPath('repair.cancelled', true);

    $this->deleteJson('/api/v1/repairs/'.$id)->assertStatus(405);

    expect(Repair::query()->where('ulid', $id)->exists())->toBeTrue()
        ->and(Vehicle::query()->where('ulid', $ready['vehicle'])->first()?->status->value)->toBe('available')
        ->and(HistoryEntry::query()->where('record_type', 'repair')->pluck('action')->all())
        ->toBe(['created', 'cancelled']);
});

it('lets a clerk and a transport manager read garages', function () {
    repairReady();
    repairActor(StaffRole::Clerk);
    $this->getJson('/api/v1/lists/garages')->assertOk()->assertJsonPath('items.0.name', 'Harbour Garage');
    repairActor(StaffRole::TransportManager);
    $this->getJson('/api/v1/lists/garages')->assertOk();
});

it('stops every role except a clerk and a transport manager from using repair routes', function (StaffRole $role) {
    $ready = repairReady();
    repairActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/repairs', repairPayload($ready))->json('repair.id');

    repairActor($role);
    $this->getJson('/api/v1/repairs')->assertForbidden();
    $this->postJson('/api/v1/repairs', repairPayload($ready))->assertForbidden();
    $this->getJson('/api/v1/repairs/'.$id)->assertForbidden();
    $this->patchJson('/api/v1/repairs/'.$id, repairPayload($ready))->assertForbidden();
    $this->postJson('/api/v1/repairs/'.$id.'/close', ['ended_on' => '2026-12-25'])->assertForbidden();
    $this->postJson('/api/v1/repairs/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('lets a clerk list and open repairs', function () {
    $ready = repairReady();
    repairActor(StaffRole::Clerk);
    $id = $this->postJson('/api/v1/repairs', repairPayload($ready))->assertCreated()->json('repair.id');

    $this->getJson('/api/v1/repairs')->assertOk()->assertJsonPath('repairs.0.id', $id);
    $this->getJson('/api/v1/repairs/'.$id)->assertOk();
});

it('asks a signed-out visitor to sign in for repairs', function () {
    $this->getJson('/api/v1/repairs')->assertUnauthorized();
    $this->postJson('/api/v1/repairs', [])->assertUnauthorized();
});

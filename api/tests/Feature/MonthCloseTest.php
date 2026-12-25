<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Months\Models\ClosedMonth;
use App\Modules\Months\Models\MonthChange;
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

function monthActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function monthPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('invoice.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, driver: string, category: string, supplier: string, file: string}
 */
function monthReady(): array
{
    $manager = monthActor(StaffRole::TransportManager);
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
        $file = test()->post('/api/v1/files', ['file' => monthPdf()], ['Accept' => 'application/json'])->json('file.id');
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

    monthActor(StaffRole::Administrator);
    $category = test()->postJson('/api/v1/lists/expense-categories', ['name' => 'Fuel'])->json('item.id');
    $supplier = test()->postJson('/api/v1/lists/suppliers', ['name' => 'City Fuel'])->json('item.id');

    Sanctum::actingAs($manager);
    $file = test()->post('/api/v1/files', ['file' => monthPdf()], ['Accept' => 'application/json'])->json('file.id');

    return [
        'vehicle' => $vehicle,
        'driver' => $driver,
        'category' => $category,
        'supplier' => $supplier,
        'file' => $file,
    ];
}

/**
 * @param  array{vehicle: string, category: string, supplier: string}  $ready
 * @return array<string, mixed>
 */
function monthExpense(array $ready, array $overrides = []): array
{
    return [
        'date' => '2026-12-10',
        'vehicle' => $ready['vehicle'],
        'category' => $ready['category'],
        'description' => 'Depot parking',
        'amount' => 250000,
        'supplier' => $ready['supplier'],
        ...$overrides,
    ];
}

it('lets a transport manager close a reviewed month, then change a record with a reason', function () {
    $ready = monthReady();
    $expense = $this->postJson('/api/v1/expenses', monthExpense($ready))->assertCreated()->json('expense.id');
    $this->postJson('/api/v1/expenses/'.$expense.'/review')->assertOk();

    $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 12])
        ->assertOk()
        ->assertJsonPath('month.year', 2026)
        ->assertJsonPath('month.month', 12)
        ->assertJsonPath('month.closed', true);

    $this->getJson('/api/v1/months')
        ->assertOk()
        ->assertJsonPath('months.0.closed', true);

    $this->postJson('/api/v1/expenses', monthExpense($ready, ['description' => 'Late parking']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.reason.0', 'This month is closed. Enter a reason.');

    $created = $this->postJson('/api/v1/expenses', monthExpense($ready, [
        'description' => 'Late parking',
        'reason' => 'Invoice arrived after close',
    ]))->assertCreated()->json('expense.id');

    $this->getJson('/api/v1/month-changes')
        ->assertOk()
        ->assertJsonPath('changes.0.record_type', 'expense')
        ->assertJsonPath('changes.0.record_id', $created)
        ->assertJsonPath('changes.0.reason', 'Invoice arrived after close');

    expect(MonthChange::query()->count())->toBe(1)
        ->and(ClosedMonth::query()->count())->toBe(1);
});

it('refuses to close a month while an expense is still unreviewed', function () {
    $ready = monthReady();
    $this->postJson('/api/v1/expenses', monthExpense($ready))->assertCreated();

    $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 12])
        ->assertConflict()
        ->assertJsonPath('message', 'Every expense in this month must be reviewed.');
});

it('stops a clerk from changing a closed month and lets a transport manager reopen it', function () {
    $ready = monthReady();
    $expense = $this->postJson('/api/v1/expenses', monthExpense($ready))->assertCreated()->json('expense.id');
    $this->postJson('/api/v1/expenses/'.$expense.'/review')->assertOk();
    $month = $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 12])->json('month.id');

    $trip = $this->postJson('/api/v1/trips', [
        'date' => '2026-12-10',
        'vehicle' => $ready['vehicle'],
        'driver' => $ready['driver'],
        'start_mileage' => 12000,
        'end_mileage' => 12040,
        'details' => 'Office run',
        'use' => 'official',
        'reason' => 'Missed page',
    ], ['Idempotency-Key' => 'month-trip-1'])->assertCreated()->json('trip.id');

    $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-10',
        'vehicle' => $ready['vehicle'],
        'mileage' => 12040,
        'litres' => '20.00',
        'cost' => 80000,
        'full_tank' => true,
        'method' => 'cash',
        'supplier' => $ready['supplier'],
        'reason' => 'Fill entered late',
    ])->assertCreated();

    monthActor(StaffRole::Clerk);
    $this->postJson('/api/v1/expenses', monthExpense($ready, [
        'description' => 'Clerk late entry',
        'reason' => 'Trying after close',
    ]))->assertForbidden();
    $this->patchJson('/api/v1/trips/'.$trip, [
        'date' => '2026-12-10',
        'vehicle' => $ready['vehicle'],
        'driver' => $ready['driver'],
        'start_mileage' => 12000,
        'end_mileage' => 12050,
        'details' => 'Office run corrected',
        'use' => 'official',
        'reason' => 'Trying after close',
    ])->assertForbidden();
    $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 11])->assertForbidden();
    $this->getJson('/api/v1/months')->assertForbidden();

    monthActor(StaffRole::TransportManager);
    $this->postJson('/api/v1/months/'.$month.'/reopen')
        ->assertOk()
        ->assertJsonPath('month.closed', false);

    monthActor(StaffRole::Clerk);
    $this->postJson('/api/v1/expenses', monthExpense($ready, ['description' => 'After reopen']))
        ->assertCreated();
});

it('lets a senior manager read closed months and later changes, and stops other roles from closing', function (StaffRole $role) {
    monthReady();
    monthActor($role);

    $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 12])->assertForbidden();
    $this->getJson('/api/v1/months')->assertForbidden();
    $this->getJson('/api/v1/month-changes')->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::Clerk,
]);

it('lets a senior manager list months and later changes', function () {
    $ready = monthReady();
    $expense = $this->postJson('/api/v1/expenses', monthExpense($ready))->assertCreated()->json('expense.id');
    $this->postJson('/api/v1/expenses/'.$expense.'/review')->assertOk();
    $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 12])->assertOk();
    $this->postJson('/api/v1/expenses', monthExpense($ready, [
        'description' => 'Late parking',
        'reason' => 'Invoice arrived after close',
    ]))->assertCreated();

    monthActor(StaffRole::SeniorManager);
    $this->getJson('/api/v1/months')->assertOk()->assertJsonPath('months.0.closed', true);
    $this->getJson('/api/v1/month-changes')
        ->assertOk()
        ->assertJsonPath('changes.0.reason', 'Invoice arrived after close');
    $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 11])->assertForbidden();
});

it('stops every role except the transport manager from reopening a month', function (StaffRole $role) {
    $ready = monthReady();
    $expense = $this->postJson('/api/v1/expenses', monthExpense($ready))->assertCreated()->json('expense.id');
    $this->postJson('/api/v1/expenses/'.$expense.'/review')->assertOk();
    $month = $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 12])->json('month.id');

    monthActor($role);
    $this->postJson('/api/v1/months/'.$month.'/reopen')->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::Clerk,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in for months', function () {
    $ready = monthReady();
    $expense = $this->postJson('/api/v1/expenses', monthExpense($ready))->assertCreated()->json('expense.id');
    $this->postJson('/api/v1/expenses/'.$expense.'/review')->assertOk();
    $month = $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 12])->json('month.id');

    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/months')->assertUnauthorized();
    $this->postJson('/api/v1/months/close', ['year' => 2026, 'month' => 12])->assertUnauthorized();
    $this->postJson('/api/v1/months/'.$month.'/reopen')->assertUnauthorized();
    $this->getJson('/api/v1/month-changes')->assertUnauthorized();
});

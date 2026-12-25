<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Colombo'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function linkActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function linkVehicle(): string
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

it('creates one invoice-missing fuel expense and adds a missing supplier', function () {
    linkActor(StaffRole::TransportManager);
    $vehicle = linkVehicle();

    $fill = $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
        'supplier_name' => 'Lane Fuel',
    ])->assertCreated();

    $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
        'supplier_name' => 'Lane Fuel',
    ])->assertCreated();

    expect(FuelRecord::query()->count())->toBe(2)
        ->and(Expense::query()->count())->toBe(2)
        ->and(ListItem::query()->where('list', ListName::ExpenseCategories)->where('name', 'Fuel')->exists())->toBeTrue()
        ->and(ListItem::query()->where('list', ListName::Suppliers)->where('name', 'Lane Fuel')->count())->toBe(1);

    $expense = Expense::query()->where('fuel_record_id', FuelRecord::query()->where('ulid', $fill->json('fuel.id'))->value('id'))->first();
    expect($expense)->not->toBeNull()
        ->and($expense?->description)->toBe('Cash 40.50 L')
        ->and($expense?->amount_cents)->toBe(125050)
        ->and($expense?->invoice_id)->toBeNull();
});

it('updates the linked expense until it is reviewed and leaves it unchanged after review', function () {
    linkActor(StaffRole::Clerk);
    $vehicle = (function () {
        linkActor(StaffRole::TransportManager);
        $id = linkVehicle();
        linkActor(StaffRole::Clerk);

        return $id;
    })();

    $fill = $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
        'supplier_name' => 'Lane Fuel',
    ])->json('fuel.id');

    $this->patchJson('/api/v1/fuel/'.$fill, [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '41.00',
        'cost' => 130000,
        'full_tank' => true,
        'method' => 'coupon',
        'coupon_code' => 'CPN-200',
        'supplier_name' => 'Lane Fuel',
    ])->assertOk();

    $record = FuelRecord::query()->where('ulid', $fill)->firstOrFail();
    $expense = Expense::query()->where('fuel_record_id', $record->id)->firstOrFail();
    expect($expense->description)->toBe('Coupon 41.00 L')
        ->and($expense->amount_cents)->toBe(130000);

    $expense->forceFill(['reviewed_at' => now()])->save();

    $this->patchJson('/api/v1/fuel/'.$fill, [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '42.00',
        'cost' => 140000,
        'full_tank' => true,
        'method' => 'coupon',
        'coupon_code' => 'CPN-200',
        'supplier_name' => 'Lane Fuel',
    ])->assertOk();

    expect($expense->fresh()?->description)->toBe('Coupon 41.00 L')
        ->and($expense->fresh()?->amount_cents)->toBe(130000);
});

it('cancels the linked expense with the fuel fill', function () {
    linkActor(StaffRole::TransportManager);
    $vehicle = linkVehicle();
    $fill = $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
        'supplier_name' => 'Lane Fuel',
    ])->json('fuel.id');

    $this->postJson('/api/v1/fuel/'.$fill.'/cancel', ['reason' => 'Entered twice'])->assertOk();

    $record = FuelRecord::query()->where('ulid', $fill)->firstOrFail();
    $expense = Expense::query()->where('fuel_record_id', $record->id)->firstOrFail();
    expect($expense->cancelled_at)->not->toBeNull()
        ->and($expense->cancellation_reason)->toBe('Entered twice');
});

it('refuses a fill with no supplier', function () {
    linkActor(StaffRole::TransportManager);
    $vehicle = linkVehicle();

    $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
    ])->assertUnprocessable();
});

it('stops every role except a clerk and a transport manager from creating a linked fuel expense', function (StaffRole $role) {
    linkActor(StaffRole::TransportManager);
    $vehicle = linkVehicle();
    linkActor($role);

    $this->postJson('/api/v1/fuel', [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125050,
        'full_tank' => true,
        'method' => 'cash',
        'supplier_name' => 'Lane Fuel',
    ])->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

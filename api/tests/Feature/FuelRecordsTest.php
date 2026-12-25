<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\History\Models\HistoryEntry;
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

function fuelActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function fuelSupplier(): string
{
    return ListItem::query()->firstOrCreate(
        ['list' => ListName::Suppliers, 'name' => 'City Fuel'],
        ['active' => true],
    )->ulid;
}

function fuelVehicle(string $registration = 'WP CAB-1234', array $overrides = []): string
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
        'registration_number' => $registration,
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 70,
        'current_mileage' => 12000,
        ...$overrides,
    ])->json('vehicle.id');
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function fuelPayload(string $vehicle, array $overrides = []): array
{
    return [
        'date' => '2026-12-24',
        'vehicle' => $vehicle,
        'mileage' => 12040,
        'litres' => '40.50',
        'cost' => 125000,
        'full_tank' => true,
        'method' => 'cash',
        'supplier' => fuelSupplier(),
        ...$overrides,
    ];
}

it('lets a transport manager create, list, correct and cancel a fuel fill', function () {
    fuelActor(StaffRole::TransportManager);
    $vehicle = fuelVehicle();

    $created = $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'method' => 'card',
        'card_last_four' => '4242',
    ]))
        ->assertCreated()
        ->assertJsonPath('fuel.date', '2026-12-24')
        ->assertJsonPath('fuel.vehicle.id', $vehicle)
        ->assertJsonPath('fuel.mileage', 12040)
        ->assertJsonPath('fuel.litres', '40.50')
        ->assertJsonPath('fuel.cost', 125000)
        ->assertJsonPath('fuel.full_tank', true)
        ->assertJsonPath('fuel.method', 'card')
        ->assertJsonPath('fuel.card_last_four', '4242')
        ->assertJsonPath('fuel.km_per_litre', null)
        ->assertJsonPath('fuel.cancelled', false);

    $id = $created->json('fuel.id');

    $this->getJson('/api/v1/fuel')->assertOk()->assertJsonPath('fuel.0.id', $id);
    $this->getJson('/api/v1/fuel/'.$id)->assertOk()->assertJsonPath('fuel.id', $id);

    $this->patchJson('/api/v1/fuel/'.$id, fuelPayload($vehicle, [
        'litres' => '41.00',
        'method' => 'coupon',
        'coupon_code' => 'CPN-100',
    ]))->assertOk()
        ->assertJsonPath('fuel.litres', '41.00')
        ->assertJsonPath('fuel.method', 'coupon')
        ->assertJsonPath('fuel.card_last_four', null)
        ->assertJsonPath('fuel.coupon_code', 'CPN-100');

    $this->postJson('/api/v1/fuel/'.$id.'/cancel', ['reason' => 'Entered twice'])
        ->assertOk()
        ->assertJsonPath('fuel.cancelled', true)
        ->assertJsonPath('fuel.cancellation_reason', 'Entered twice');

    $this->patchJson('/api/v1/fuel/'.$id, fuelPayload($vehicle))->assertStatus(409);
    $this->deleteJson('/api/v1/fuel/'.$id)->assertStatus(405);

    expect(FuelRecord::query()->where('ulid', $id)->exists())->toBeTrue()
        ->and(HistoryEntry::query()->where('record_type', 'fuel')->pluck('action')->all())
        ->toBe(['created', 'updated', 'cancelled']);
});

it('lets a clerk list, create and correct fuel fills', function () {
    fuelActor(StaffRole::TransportManager);
    $vehicle = fuelVehicle();
    fuelActor(StaffRole::Clerk);

    $id = $this->postJson('/api/v1/fuel', fuelPayload($vehicle))
        ->assertCreated()
        ->json('fuel.id');

    $this->getJson('/api/v1/fuel')->assertOk()->assertJsonPath('fuel.0.id', $id);
    $this->patchJson('/api/v1/fuel/'.$id, fuelPayload($vehicle, ['mileage' => 12050]))
        ->assertOk()
        ->assertJsonPath('fuel.mileage', 12050);
});

it('stops every role except a clerk and a transport manager from using fuel routes', function (StaffRole $role) {
    fuelActor(StaffRole::TransportManager);
    $vehicle = fuelVehicle();
    $id = $this->postJson('/api/v1/fuel', fuelPayload($vehicle))->json('fuel.id');

    fuelActor($role);

    $this->getJson('/api/v1/fuel')->assertForbidden();
    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, ['mileage' => 12100]))->assertForbidden();
    $this->getJson('/api/v1/fuel/'.$id)->assertForbidden();
    $this->patchJson('/api/v1/fuel/'.$id, fuelPayload($vehicle))->assertForbidden();
    $this->postJson('/api/v1/fuel/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in for fuel', function () {
    $this->getJson('/api/v1/fuel')->assertUnauthorized();
    $this->postJson('/api/v1/fuel', [])->assertUnauthorized();
});

it('requires a coupon number or code and keeps it off any other method', function () {
    fuelActor(StaffRole::TransportManager);
    $vehicle = fuelVehicle();

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, ['method' => 'coupon']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.coupon_code.0', 'Enter the coupon number or code.');

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'method' => 'cash',
        'coupon_code' => 'CPN-100',
    ]))->assertUnprocessable()
        ->assertJsonPath('errors.coupon_code.0', 'A coupon number or code is kept only for a coupon payment.');

    $created = $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'method' => 'coupon',
        'coupon_code' => '  8821  ',
    ]))->assertCreated()
        ->assertJsonPath('fuel.coupon_code', '8821')
        ->assertJsonPath('fuel.cost', 125000);

    expect($created->json('fuel.coupon_code'))->toBe('8821');
});

it('requires the last four digits of a card and refuses a full card number', function () {
    fuelActor(StaffRole::TransportManager);
    $vehicle = fuelVehicle();

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, ['method' => 'card']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.card_last_four.0', 'Enter the last four digits of the card.');

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'method' => 'card',
        'card_last_four' => '4242424242424242',
    ]))->assertUnprocessable();
});

it('calculates km per litre from every litre after the previous full tank', function () {
    fuelActor(StaffRole::TransportManager);
    $vehicle = fuelVehicle();

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'mileage' => 12000,
        'litres' => '40.00',
        'full_tank' => true,
    ]))->assertCreated()->assertJsonPath('fuel.km_per_litre', null);

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'date' => '2026-12-25',
        'mileage' => 12100,
        'litres' => '10.00',
        'full_tank' => false,
    ]))->assertCreated()->assertJsonPath('fuel.km_per_litre', null);

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'date' => '2026-12-26',
        'mileage' => 12400,
        'litres' => '30.00',
        'full_tank' => true,
    ]))->assertCreated()->assertJsonPath('fuel.km_per_litre', '10.00');
});

it('saves a fill with a warning when litres exceed the tank, use is unusual, or the weekly quota is passed', function () {
    fuelActor(StaffRole::TransportManager);
    $vehicle = fuelVehicle('WP CAB-1234', ['weekly_quota_litres' => '50.00']);

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'mileage' => 12000,
        'litres' => '40.00',
        'full_tank' => true,
    ]))->assertCreated();

    $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'date' => '2026-12-26',
        'mileage' => 12400,
        'litres' => '50.00',
        'full_tank' => true,
    ]))->assertCreated()->assertJsonPath('fuel.km_per_litre', '8.00');

    $over = $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'date' => '2026-12-27',
        'mileage' => 12410,
        'litres' => '80.00',
        'full_tank' => false,
    ]))->assertCreated();

    expect(collect($over->json('fuel.warnings'))->pluck('code')->all())
        ->toContain('tank_size')
        ->toContain('weekly_quota');

    $drop = $this->postJson('/api/v1/fuel', fuelPayload($vehicle, [
        'date' => '2026-12-28',
        'mileage' => 12700,
        'litres' => '50.00',
        'full_tank' => true,
    ]))->assertCreated()->assertJsonPath('fuel.km_per_litre', '2.31');

    expect(collect($drop->json('fuel.warnings'))->pluck('code')->all())->toContain('unusual_use');
});

it('lets a transport manager set a weekly quota and stops a clerk changing it', function () {
    fuelActor(StaffRole::TransportManager);
    $vehicle = fuelVehicle();

    $this->getJson('/api/v1/vehicles/'.$vehicle)
        ->assertOk()
        ->assertJsonPath('vehicle.weekly_quota_litres', null);

    $current = $this->getJson('/api/v1/vehicles/'.$vehicle)->json('vehicle');
    $this->patchJson('/api/v1/vehicles/'.$vehicle, [
        'registration_number' => $current['registration_number'],
        'vehicle_type' => $current['vehicle_type']['id'],
        'vehicle_group' => $current['vehicle_group']['id'],
        'fuel_type' => $current['fuel_type']['id'],
        'ownership' => $current['ownership'],
        'status' => $current['status'],
        'tank_size' => $current['tank_size'],
        'current_mileage' => $current['current_mileage'],
        'weekly_quota_litres' => '45.50',
    ])->assertOk()->assertJsonPath('vehicle.weekly_quota_litres', '45.50');

    fuelActor(StaffRole::Clerk);
    $this->patchJson('/api/v1/vehicles/'.$vehicle, [
        'weekly_quota_litres' => '10.00',
    ])->assertForbidden();
});

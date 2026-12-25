<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Enums\VehicleStatus;
use App\Modules\Vehicles\Models\Vehicle;
use Database\Seeders\RolesAndPermissionsSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function vehiclesActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

/** @return array{type: ListItem, group: ListItem, fuel: ListItem} */
function vehicleLists(): array
{
    return [
        'type' => ListItem::query()->create(['list' => ListName::VehicleTypes, 'name' => 'Van', 'active' => true]),
        'group' => ListItem::query()->create(['list' => ListName::VehicleGroups, 'name' => 'Colombo', 'active' => true]),
        'fuel' => ListItem::query()->create(['list' => ListName::FuelTypes, 'name' => 'Diesel', 'active' => true]),
    ];
}

/**
 * @param  array{type: ListItem, group: ListItem, fuel: ListItem}  $lists
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function vehiclePayload(array $lists, array $overrides = []): array
{
    return [
        'registration_number' => 'WP CAB-1234',
        'vehicle_type' => $lists['type']->ulid,
        'vehicle_group' => $lists['group']->ulid,
        'fuel_type' => $lists['fuel']->ulid,
        'ownership' => 'Organisation',
        'status' => VehicleStatus::Available->value,
        'tank_size' => 70,
        'current_mileage' => 12000,
        ...$overrides,
    ];
}

it('lets a transport manager keep a vehicle with the required fields', function () {
    vehiclesActor(StaffRole::TransportManager);
    $lists = vehicleLists();

    $created = $this->postJson('/api/v1/vehicles', vehiclePayload($lists))
        ->assertCreated()
        ->assertJsonPath('vehicle.registration_number', 'WP CAB-1234')
        ->assertJsonPath('vehicle.vehicle_type.name', 'Van')
        ->assertJsonPath('vehicle.vehicle_group.name', 'Colombo')
        ->assertJsonPath('vehicle.fuel_type.name', 'Diesel')
        ->assertJsonPath('vehicle.ownership', 'Organisation')
        ->assertJsonPath('vehicle.status', 'available')
        ->assertJsonPath('vehicle.tank_size', 70)
        ->assertJsonPath('vehicle.current_mileage', 12000)
        ->assertJsonPath('vehicle.cancelled', false);

    $id = $created->json('vehicle.id');

    $this->getJson('/api/v1/vehicles')
        ->assertOk()
        ->assertJsonPath('vehicles.0.id', $id);

    $this->getJson('/api/v1/vehicles/'.$id)
        ->assertOk()
        ->assertJsonPath('vehicle.id', $id);

    $this->patchJson('/api/v1/vehicles/'.$id, vehiclePayload($lists, [
        'status' => VehicleStatus::UnderRepair->value,
        'current_mileage' => 12150,
        'tank_size' => 72,
        'ownership' => 'Hired',
    ]))->assertOk()
        ->assertJsonPath('vehicle.status', 'under_repair')
        ->assertJsonPath('vehicle.current_mileage', 12150)
        ->assertJsonPath('vehicle.tank_size', 72)
        ->assertJsonPath('vehicle.ownership', 'Hired');

    $this->patchJson('/api/v1/vehicles/'.$id, vehiclePayload($lists, [
        'status' => VehicleStatus::InUse->value,
    ]))->assertOk()->assertJsonPath('vehicle.status', 'in_use');

    $this->patchJson('/api/v1/vehicles/'.$id, vehiclePayload($lists, [
        'status' => VehicleStatus::Disposed->value,
    ]))->assertOk()->assertJsonPath('vehicle.status', 'disposed');

    expect(HistoryEntry::query()->where('record_type', 'vehicle')->where('record_id', $id)->count())->toBe(4);
});

it('treats registration numbers as the same when only spaces, hyphens or case differ', function () {
    vehiclesActor(StaffRole::TransportManager);
    $lists = vehicleLists();

    $this->postJson('/api/v1/vehicles', vehiclePayload($lists, [
        'registration_number' => 'WP CAB-1234',
    ]))->assertCreated();

    $this->postJson('/api/v1/vehicles', vehiclePayload($lists, [
        'registration_number' => 'wp cab 1234',
    ]))->assertUnprocessable()
        ->assertJsonPath('errors.registration_number.0', 'This registration number is already used.');

    $this->postJson('/api/v1/vehicles', vehiclePayload($lists, [
        'registration_number' => 'WP-CAB-1234',
    ]))->assertUnprocessable();

    $other = $this->postJson('/api/v1/vehicles', vehiclePayload($lists, [
        'registration_number' => 'WP CAB-9999',
    ]))->assertCreated();

    $this->patchJson('/api/v1/vehicles/'.$other->json('vehicle.id'), vehiclePayload($lists, [
        'registration_number' => 'wp-cab-1234',
    ]))->assertUnprocessable();
});

it('cancels a vehicle with a reason and never deletes it', function () {
    vehiclesActor(StaffRole::TransportManager);
    $lists = vehicleLists();
    $id = $this->postJson('/api/v1/vehicles', vehiclePayload($lists))->json('vehicle.id');

    $this->postJson('/api/v1/vehicles/'.$id.'/cancel', [])->assertUnprocessable();

    $this->postJson('/api/v1/vehicles/'.$id.'/cancel', ['reason' => 'Sold after disposal'])
        ->assertOk()
        ->assertJsonPath('vehicle.cancelled', true)
        ->assertJsonPath('vehicle.cancellation_reason', 'Sold after disposal');

    $this->patchJson('/api/v1/vehicles/'.$id, vehiclePayload($lists, [
        'current_mileage' => 13000,
    ]))->assertStatus(409);

    $this->postJson('/api/v1/vehicles/'.$id.'/cancel', ['reason' => 'Again'])->assertStatus(409);

    $this->deleteJson('/api/v1/vehicles/'.$id)->assertStatus(405);

    expect(Vehicle::query()->where('ulid', $id)->exists())->toBeTrue()
        ->and(HistoryEntry::query()->where('record_type', 'vehicle')->where('action', 'cancelled')->value('reason'))
        ->toBe('Sold after disposal');
});

it('takes a vehicle out of the fleet by cancelling it with a reason', function () {
    vehiclesActor(StaffRole::TransportManager);
    $lists = vehicleLists();
    $id = $this->postJson('/api/v1/vehicles', vehiclePayload($lists, [
        'ownership' => 'Hired',
    ]))->json('vehicle.id');

    $this->postJson('/api/v1/vehicles/'.$id.'/cancel', ['reason' => 'Left the fleet'])
        ->assertOk()
        ->assertJsonPath('vehicle.cancelled', true)
        ->assertJsonPath('vehicle.cancellation_reason', 'Left the fleet')
        ->assertJsonPath('vehicle.ownership', 'Hired');

    $this->getJson('/api/v1/vehicles')
        ->assertOk()
        ->assertJsonPath('vehicles.0.id', $id)
        ->assertJsonPath('vehicles.0.cancelled', true);

    $this->getJson('/api/v1/vehicles/'.$id)
        ->assertOk()
        ->assertJsonPath('vehicle.cancelled', true);

    expect(Vehicle::query()->where('ulid', $id)->exists())->toBeTrue();
});

it('stops every role except the transport manager from using vehicle routes', function (StaffRole $role) {
    vehiclesActor(StaffRole::TransportManager);
    $lists = vehicleLists();
    $id = $this->postJson('/api/v1/vehicles', vehiclePayload($lists))->json('vehicle.id');

    vehiclesActor($role);

    $this->getJson('/api/v1/vehicles')->assertForbidden();
    $this->getJson('/api/v1/vehicles/'.$id)->assertForbidden();
    $this->postJson('/api/v1/vehicles', vehiclePayload($lists, ['registration_number' => 'WP CAB-0001']))->assertForbidden();
    $this->patchJson('/api/v1/vehicles/'.$id, vehiclePayload($lists))->assertForbidden();
    $this->postJson('/api/v1/vehicles/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();

    expect(Vehicle::query()->where('ulid', $id)->value('current_mileage'))->toBe(12000);
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('lets a clerk read vehicles and stops them changing vehicles', function () {
    vehiclesActor(StaffRole::TransportManager);
    $lists = vehicleLists();
    $id = $this->postJson('/api/v1/vehicles', vehiclePayload($lists))->json('vehicle.id');

    vehiclesActor(StaffRole::Clerk);

    $this->getJson('/api/v1/vehicles')->assertOk()->assertJsonPath('vehicles.0.id', $id)
        ->assertJsonPath('vehicles.0.current_mileage', 12000);
    $this->getJson('/api/v1/vehicles/'.$id)->assertOk()->assertJsonPath('vehicle.id', $id);
    $this->postJson('/api/v1/vehicles', vehiclePayload($lists, ['registration_number' => 'WP CAB-0001']))->assertForbidden();
    $this->patchJson('/api/v1/vehicles/'.$id, vehiclePayload($lists))->assertForbidden();
    $this->postJson('/api/v1/vehicles/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
});

it('asks a signed-out visitor to sign in', function () {
    $this->getJson('/api/v1/vehicles')->assertUnauthorized();
    $this->postJson('/api/v1/vehicles', [])->assertUnauthorized();
});

it('rejects a switched-off list item and a decimal mileage', function () {
    vehiclesActor(StaffRole::TransportManager);
    $lists = vehicleLists();
    $lists['type']->update(['active' => false]);

    $this->postJson('/api/v1/vehicles', vehiclePayload($lists))
        ->assertUnprocessable()
        ->assertJsonPath('errors.vehicle_type.0', 'That vehicle type is switched off.');

    $lists['type']->update(['active' => true]);

    $this->postJson('/api/v1/vehicles', vehiclePayload($lists, [
        'current_mileage' => 12.5,
    ]))->assertUnprocessable();

    $this->postJson('/api/v1/vehicles', vehiclePayload($lists, [
        'tank_size' => 0,
    ]))->assertUnprocessable();
});

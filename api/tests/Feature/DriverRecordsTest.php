<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Drivers\Models\Driver;
use App\Modules\History\Models\HistoryEntry;
use Database\Seeders\RolesAndPermissionsSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function driversActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function driverPayload(array $overrides = []): array
{
    return [
        'name' => 'Nimal Perera',
        'contact_details' => '077 000 0000',
        'licence_number' => 'B1234567',
        'licence_classes' => ['B', 'C'],
        'licence_expiry' => '2027-06-30',
        ...$overrides,
    ];
}

it('lets a transport manager keep a driver with the required fields', function () {
    driversActor(StaffRole::TransportManager);

    $created = $this->postJson('/api/v1/drivers', driverPayload())
        ->assertCreated()
        ->assertJsonPath('driver.name', 'Nimal Perera')
        ->assertJsonPath('driver.contact_details', '077 000 0000')
        ->assertJsonPath('driver.licence_number', 'B1234567')
        ->assertJsonPath('driver.licence_classes', ['B', 'C'])
        ->assertJsonPath('driver.licence_expiry', '2027-06-30')
        ->assertJsonPath('driver.cancelled', false)
        ->assertJsonPath('driver.not_working', false)
        ->assertJsonMissingPath('driver.email')
        ->assertJsonMissingPath('driver.password');

    $id = $created->json('driver.id');

    $this->getJson('/api/v1/drivers')
        ->assertOk()
        ->assertJsonPath('drivers.0.id', $id);

    $this->getJson('/api/v1/drivers/'.$id)
        ->assertOk()
        ->assertJsonPath('driver.id', $id)
        ->assertJsonPath('driver.contact_details', '077 000 0000');

    $this->patchJson('/api/v1/drivers/'.$id, driverPayload([
        'contact_details' => '011 000 0000',
        'licence_classes' => ['B'],
        'licence_expiry' => '2028-01-15',
    ]))->assertOk()
        ->assertJsonPath('driver.contact_details', '011 000 0000')
        ->assertJsonPath('driver.licence_classes', ['B'])
        ->assertJsonPath('driver.licence_expiry', '2028-01-15');

    expect(HistoryEntry::query()->where('record_type', 'driver')->where('record_id', $id)->count())->toBe(2)
        ->and(User::query()->where('name', 'Nimal Perera')->exists())->toBeFalse();
});

it('keeps drivers as profiles with no login', function () {
    driversActor(StaffRole::TransportManager);

    $this->postJson('/api/v1/drivers', driverPayload([
        'email' => 'nimal@example.test',
        'password' => 'secret-password',
    ]))->assertCreated();

    expect(User::query()->where('email', 'nimal@example.test')->exists())->toBeFalse()
        ->and(Driver::query()->count())->toBe(1);
});

it('cancels a driver with a reason and never deletes it', function () {
    driversActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/drivers', driverPayload())->json('driver.id');

    $this->postJson('/api/v1/drivers/'.$id.'/cancel', [])->assertUnprocessable();

    $this->postJson('/api/v1/drivers/'.$id.'/cancel', ['reason' => 'Left the organisation'])
        ->assertOk()
        ->assertJsonPath('driver.cancelled', true)
        ->assertJsonPath('driver.cancellation_reason', 'Left the organisation');

    $this->patchJson('/api/v1/drivers/'.$id, driverPayload([
        'name' => 'Changed',
    ]))->assertStatus(409);

    $this->postJson('/api/v1/drivers/'.$id.'/cancel', ['reason' => 'Again'])->assertStatus(409);

    $this->deleteJson('/api/v1/drivers/'.$id)->assertStatus(405);

    expect(Driver::query()->where('ulid', $id)->exists())->toBeTrue()
        ->and(HistoryEntry::query()->where('record_type', 'driver')->where('action', 'cancelled')->value('reason'))
        ->toBe('Left the organisation');
});

it('stops every role except the transport manager from seeing driver personal details', function (StaffRole $role) {
    driversActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/drivers', driverPayload())->json('driver.id');

    driversActor($role);

    $this->getJson('/api/v1/drivers')->assertForbidden();
    $this->getJson('/api/v1/drivers/'.$id)->assertForbidden();
    $this->postJson('/api/v1/drivers', driverPayload(['licence_number' => 'B0000001']))->assertForbidden();
    $this->patchJson('/api/v1/drivers/'.$id, driverPayload())->assertForbidden();
    $this->postJson('/api/v1/drivers/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();

    expect(Driver::query()->where('ulid', $id)->value('contact_details'))->toBe('077 000 0000');
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('lets a clerk read driver names without personal details and stops them changing drivers', function () {
    driversActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/drivers', driverPayload())->json('driver.id');

    driversActor(StaffRole::Clerk);

    $this->getJson('/api/v1/drivers')
        ->assertOk()
        ->assertJsonPath('drivers.0.id', $id)
        ->assertJsonPath('drivers.0.name', 'Nimal Perera')
        ->assertJsonPath('drivers.0.not_working', false)
        ->assertJsonMissingPath('drivers.0.contact_details')
        ->assertJsonMissingPath('drivers.0.licence_number');
    $this->getJson('/api/v1/drivers/'.$id)
        ->assertOk()
        ->assertJsonPath('driver.name', 'Nimal Perera')
        ->assertJsonMissingPath('driver.contact_details')
        ->assertJsonMissingPath('driver.licence_expiry');
    $this->postJson('/api/v1/drivers', driverPayload(['licence_number' => 'B0000001']))->assertForbidden();
    $this->patchJson('/api/v1/drivers/'.$id, driverPayload())->assertForbidden();
    $this->postJson('/api/v1/drivers/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
});

it('lets a transport manager mark a driver on leave or not working and then working again', function () {
    driversActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/drivers', driverPayload())->json('driver.id');

    $this->postJson('/api/v1/drivers/'.$id.'/not-working')
        ->assertOk()
        ->assertJsonPath('driver.not_working', true);

    $this->postJson('/api/v1/drivers/'.$id.'/not-working')->assertStatus(409);

    $this->postJson('/api/v1/drivers/'.$id.'/working')
        ->assertOk()
        ->assertJsonPath('driver.not_working', false);

    $this->postJson('/api/v1/drivers/'.$id.'/working')->assertStatus(409);

    expect(HistoryEntry::query()->where('record_type', 'driver')->where('record_id', $id)->orderBy('id')->pluck('action')->all())
        ->toBe(['created', 'not_working', 'working']);
});

it('refuses to mark a cancelled driver on leave or working', function () {
    driversActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/drivers', driverPayload())->json('driver.id');
    $this->postJson('/api/v1/drivers/'.$id.'/cancel', ['reason' => 'Left the organisation'])->assertOk();

    $this->postJson('/api/v1/drivers/'.$id.'/not-working')->assertStatus(409);
    $this->postJson('/api/v1/drivers/'.$id.'/working')->assertStatus(409);
});

it('stops a clerk and every other role except the transport manager from marking leave', function (StaffRole $role) {
    driversActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/drivers', driverPayload())->json('driver.id');

    driversActor($role);

    $this->postJson('/api/v1/drivers/'.$id.'/not-working')->assertForbidden();
    $this->postJson('/api/v1/drivers/'.$id.'/working')->assertForbidden();
})->with([
    StaffRole::Clerk,
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in', function () {
    $this->getJson('/api/v1/drivers')->assertUnauthorized();
    $this->postJson('/api/v1/drivers', [])->assertUnauthorized();
});

it('rejects a driver without licence classes', function () {
    driversActor(StaffRole::TransportManager);

    $this->postJson('/api/v1/drivers', driverPayload([
        'licence_classes' => [],
    ]))->assertUnprocessable();
});

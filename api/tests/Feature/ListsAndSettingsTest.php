<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Database\Seeders\RolesAndPermissionsSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function listsActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

it('lets a super admin and an administrator manage every list', function (StaffRole $role, ListName $list) {
    listsActor($role);

    $created = $this->postJson('/api/v1/lists/'.$list->value, ['name' => 'Sample '.$list->value])
        ->assertCreated()
        ->assertJsonPath('item.name', 'Sample '.$list->value)
        ->assertJsonPath('item.active', true);

    $id = $created->json('item.id');

    $this->getJson('/api/v1/lists/'.$list->value)
        ->assertOk()
        ->assertJsonPath('items.0.id', $id);

    $this->patchJson('/api/v1/lists/'.$list->value.'/'.$id, ['name' => 'Renamed '.$list->value])
        ->assertOk()
        ->assertJsonPath('item.name', 'Renamed '.$list->value);

    $this->postJson('/api/v1/lists/'.$list->value.'/'.$id.'/switch-off', ['reason' => 'No longer used'])
        ->assertOk()
        ->assertJsonPath('item.active', false);

    $this->postJson('/api/v1/lists/'.$list->value.'/'.$id.'/switch-on')
        ->assertOk()
        ->assertJsonPath('item.active', true);

    expect(ListItem::query()->where('ulid', $id)->exists())->toBeTrue()
        ->and(HistoryEntry::query()->where('record_type', 'list_item')->where('record_id', $id)->count())->toBe(4);
})->with([StaffRole::SuperAdmin, StaffRole::Administrator])->with(ListName::cases());

it('lets a transport manager read vehicle lists and stops them changing lists', function () {
    listsActor(StaffRole::TransportManager);
    $item = ListItem::query()->create(['list' => ListName::VehicleTypes, 'name' => 'Van', 'active' => true]);
    ListItem::query()->create(['list' => ListName::VehicleGroups, 'name' => 'Colombo', 'active' => true]);
    ListItem::query()->create(['list' => ListName::FuelTypes, 'name' => 'Diesel', 'active' => true]);
    ListItem::query()->create(['list' => ListName::Suppliers, 'name' => 'City Fuel', 'active' => true]);

    $this->getJson('/api/v1/lists/vehicle-types')->assertOk()->assertJsonPath('items.0.name', 'Van');
    $this->getJson('/api/v1/lists/vehicle-groups')->assertOk();
    $this->getJson('/api/v1/lists/fuel-types')->assertOk();
    $this->getJson('/api/v1/lists/suppliers')->assertOk()->assertJsonPath('items.0.name', 'City Fuel');
    $this->getJson('/api/v1/lists/expense-categories')->assertOk();
    $this->postJson('/api/v1/lists/vehicle-types', ['name' => 'Minibus'])->assertForbidden();
    $this->patchJson('/api/v1/lists/vehicle-types/'.$item->ulid, ['name' => 'Coach'])->assertForbidden();
    $this->postJson('/api/v1/lists/vehicle-types/'.$item->ulid.'/switch-off')->assertForbidden();
    $this->postJson('/api/v1/lists/vehicle-types/'.$item->ulid.'/switch-on')->assertForbidden();

    expect($item->fresh()?->name)->toBe('Van')
        ->and($item->fresh()?->active)->toBeTrue();
});

it('lets a clerk read expense categories, suppliers and vehicle types', function () {
    listsActor(StaffRole::Administrator);
    $this->postJson('/api/v1/lists/expense-categories', ['name' => 'Fuel'])->assertCreated();
    $this->postJson('/api/v1/lists/suppliers', ['name' => 'City Fuel'])->assertCreated();
    $this->postJson('/api/v1/lists/vehicle-types', ['name' => 'Van'])->assertCreated();

    listsActor(StaffRole::Clerk);
    $this->getJson('/api/v1/lists/expense-categories')->assertOk()->assertJsonPath('items.0.name', 'Fuel');
    $this->getJson('/api/v1/lists/suppliers')->assertOk()->assertJsonPath('items.0.name', 'City Fuel');
    $this->getJson('/api/v1/lists/vehicle-types')->assertOk()->assertJsonPath('items.0.name', 'Van');
    $this->getJson('/api/v1/lists/vehicle-groups')->assertForbidden();
    $this->postJson('/api/v1/lists/suppliers', ['name' => 'Other'])->assertForbidden();
});

it('stops roles without list management from changing lists', function (StaffRole $role) {
    listsActor($role);
    $item = ListItem::query()->create(['list' => ListName::VehicleTypes, 'name' => 'Van', 'active' => true]);

    if ($role !== StaffRole::Clerk) {
        $this->getJson('/api/v1/lists/vehicle-types')->assertForbidden();
    } else {
        $this->getJson('/api/v1/lists/vehicle-types')->assertOk();
    }
    $this->postJson('/api/v1/lists/vehicle-types', ['name' => 'Minibus'])->assertForbidden();
    $this->patchJson('/api/v1/lists/vehicle-types/'.$item->ulid, ['name' => 'Coach'])->assertForbidden();
    $this->postJson('/api/v1/lists/vehicle-types/'.$item->ulid.'/switch-off')->assertForbidden();
    $this->postJson('/api/v1/lists/vehicle-types/'.$item->ulid.'/switch-on')->assertForbidden();

    expect($item->fresh()?->name)->toBe('Van')
        ->and($item->fresh()?->active)->toBeTrue();
})->with([StaffRole::Clerk, StaffRole::SeniorManager]);

it('does not delete a list item', function () {
    listsActor(StaffRole::Administrator);
    $item = ListItem::query()->create(['list' => ListName::Suppliers, 'name' => 'City Fuel', 'active' => true]);

    $this->deleteJson('/api/v1/lists/suppliers/'.$item->ulid)->assertStatus(405);

    expect(ListItem::query()->whereKey($item->id)->exists())->toBeTrue();
});

it('lets a super admin and an administrator read and save settings', function (StaffRole $role) {
    listsActor($role);

    $this->getJson('/api/v1/settings')
        ->assertOk()
        ->assertJsonPath('settings.reminder_days', [])
        ->assertJsonPath('settings.daily_email_time', null)
        ->assertJsonPath('settings.second_review', false);

    $this->putJson('/api/v1/settings', [
        'reminder_days' => [30, 14, 7],
        'daily_email_time' => '07:30',
        'second_review' => true,
    ])->assertOk()
        ->assertJsonPath('settings.reminder_days', [30, 14, 7])
        ->assertJsonPath('settings.daily_email_time', '07:30')
        ->assertJsonPath('settings.second_review', true);

    expect(HistoryEntry::query()->where('record_type', 'settings')->where('action', 'updated')->exists())->toBeTrue();
})->with([StaffRole::SuperAdmin, StaffRole::Administrator]);

it('stops roles without settings management from reading or saving settings', function (StaffRole $role) {
    listsActor($role);

    $this->getJson('/api/v1/settings')->assertForbidden();
    $this->putJson('/api/v1/settings', [
        'reminder_days' => [7],
        'daily_email_time' => '08:00',
        'second_review' => false,
    ])->assertForbidden();
})->with([StaffRole::TransportManager, StaffRole::Clerk, StaffRole::SeniorManager]);

it('requires a signed-in user for lists and settings', function () {
    $item = ListItem::query()->create(['list' => ListName::Garages, 'name' => 'City Garage', 'active' => true]);

    $this->getJson('/api/v1/lists/garages')->assertUnauthorized();
    $this->postJson('/api/v1/lists/garages', ['name' => 'Harbour Garage'])->assertUnauthorized();
    $this->patchJson('/api/v1/lists/garages/'.$item->ulid, ['name' => 'Yard'])->assertUnauthorized();
    $this->postJson('/api/v1/lists/garages/'.$item->ulid.'/switch-off')->assertUnauthorized();
    $this->postJson('/api/v1/lists/garages/'.$item->ulid.'/switch-on')->assertUnauthorized();
    $this->getJson('/api/v1/settings')->assertUnauthorized();
    $this->putJson('/api/v1/settings', [
        'reminder_days' => [7],
        'daily_email_time' => '08:00',
        'second_review' => false,
    ])->assertUnauthorized();
});

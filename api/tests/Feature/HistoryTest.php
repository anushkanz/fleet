<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use Database\Seeders\RolesAndPermissionsSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('logs who, when, old value, new value, reason and request id when a user is changed', function () {
    $admin = User::factory()->withRole(StaffRole::Administrator)->create();
    Sanctum::actingAs($admin);
    $user = User::factory()->withRole(StaffRole::Clerk)->create(['name' => 'Old Name']);

    $this->withHeader('X-Request-Id', '01JABCDEFGHJKMNPQRSTVWXYZ0')
        ->patchJson('/api/v1/users/'.$user->ulid, [
            'name' => 'New Name',
            'email' => $user->email,
            'role' => StaffRole::Clerk->value,
        ])->assertOk();

    $entry = HistoryEntry::query()->where('action', 'updated')->first();

    expect($entry)->not->toBeNull()
        ->and($entry->actor_id)->toBe($admin->id)
        ->and($entry->record_type)->toBe('user')
        ->and($entry->record_id)->toBe($user->ulid)
        ->and($entry->old_values['name'])->toBe('Old Name')
        ->and($entry->new_values['name'])->toBe('New Name')
        ->and($entry->request_id)->toBe('01JABCDEFGHJKMNPQRSTVWXYZ0')
        ->and($entry->created_at)->not->toBeNull();

    $this->postJson('/api/v1/users/'.$user->ulid.'/deactivate', [
        'reason' => 'Left the office',
    ])->assertOk();

    expect(HistoryEntry::query()->where('action', 'deactivated')->value('reason'))->toBe('Left the office');
});

it('lets a senior manager read history filtered by record, user and date', function () {
    $admin = User::factory()->withRole(StaffRole::Administrator)->create();
    Sanctum::actingAs($admin);
    $user = User::factory()->withRole(StaffRole::Clerk)->create();

    $this->patchJson('/api/v1/users/'.$user->ulid, [
        'name' => 'Changed',
        'email' => $user->email,
        'role' => StaffRole::Clerk->value,
    ])->assertOk();

    $senior = User::factory()->withRole(StaffRole::SeniorManager)->create();
    Sanctum::actingAs($senior);

    $this->getJson('/api/v1/history?record_type=user&record_id='.$user->ulid.'&user='.$admin->ulid.'&date='.now(config('app.business_timezone'))->toDateString())
        ->assertOk()
        ->assertJsonPath('history.0.record_id', $user->ulid)
        ->assertJsonPath('history.0.who', $admin->ulid)
        ->assertJsonPath('history.0.action', 'updated');
});

it('requires a signed-in user to read the history', function () {
    $this->getJson('/api/v1/history')->assertUnauthorized();
});

it('lets only a senior manager read the history', function (StaffRole $role) {
    Sanctum::actingAs(User::factory()->withRole($role)->create());

    $response = $this->getJson('/api/v1/history');

    if ($role === StaffRole::SeniorManager) {
        $response->assertOk();
    } else {
        $response->assertForbidden();
    }
})->with(StaffRole::cases());

it('has no route that can edit or delete history', function () {
    Sanctum::actingAs(User::factory()->withRole(StaffRole::SeniorManager)->create());
    $entry = HistoryEntry::query()->create([
        'record_type' => 'user',
        'record_id' => '01JABCDEFGHJKMNPQRSTVWXYZ1',
        'action' => 'updated',
    ]);

    $this->patchJson('/api/v1/history/'.$entry->ulid, ['reason' => 'no'])->assertNotFound();
    $this->deleteJson('/api/v1/history/'.$entry->ulid)->assertNotFound();
    $this->putJson('/api/v1/history', [])->assertStatus(405);
    $this->postJson('/api/v1/history', [])->assertStatus(405);
});

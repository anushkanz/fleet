<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Access\Notifications\PasswordLinkNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function manager(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

it('lets a super admin and an administrator create a clerk and emails a set-password link', function (StaffRole $role) {
    Notification::fake();
    manager($role);

    $response = $this->postJson('/api/v1/users', [
        'name' => 'New Clerk',
        'email' => 'new.clerk@example.test',
        'role' => StaffRole::Clerk->value,
    ])->assertCreated()
        ->assertJsonPath('user.email', 'new.clerk@example.test')
        ->assertJsonPath('user.role', StaffRole::Clerk->value)
        ->assertJsonPath('user.invitation_pending', true);

    $created = User::query()->where('email', 'new.clerk@example.test')->first();

    expect($created)->not->toBeNull()
        ->and($created->password)->toBeNull()
        ->and($created->ulid)->toBe($response->json('user.id'));

    Notification::assertSentTo($created, PasswordLinkNotification::class);
})->with([StaffRole::SuperAdmin, StaffRole::Administrator]);

it('stops roles without user management from creating a user', function (StaffRole $role) {
    manager($role);

    $this->postJson('/api/v1/users', [
        'name' => 'Nope',
        'email' => 'nope@example.test',
        'role' => StaffRole::Clerk->value,
    ])->assertForbidden();
})->with([StaffRole::TransportManager, StaffRole::Clerk, StaffRole::SeniorManager]);

it('lets only a super admin create or change an administrator', function (StaffRole $role) {
    manager($role);

    $create = $this->postJson('/api/v1/users', [
        'name' => 'New Admin',
        'email' => 'new.admin@example.test',
        'role' => StaffRole::Administrator->value,
    ]);

    if ($role === StaffRole::SuperAdmin) {
        $create->assertCreated();
    } else {
        $create->assertForbidden();
    }
})->with(StaffRole::cases());

it('edits a user name, email and role', function () {
    manager(StaffRole::Administrator);
    $user = User::factory()->withRole(StaffRole::Clerk)->create();

    $this->patchJson('/api/v1/users/'.$user->ulid, [
        'name' => 'Edited Clerk',
        'email' => 'edited.clerk@example.test',
        'role' => StaffRole::TransportManager->value,
    ])->assertOk()
        ->assertJsonPath('user.name', 'Edited Clerk')
        ->assertJsonPath('user.role', StaffRole::TransportManager->value);

    expect($user->fresh()->hasRole(StaffRole::TransportManager->value))->toBeTrue();
});

it('deactivates a user and ends every session', function () {
    manager(StaffRole::Administrator);
    $user = User::factory()->withRole(StaffRole::Clerk)->create();
    $user->createToken('staff');
    $user->createToken('other');

    $this->postJson('/api/v1/users/'.$user->ulid.'/deactivate')
        ->assertOk()
        ->assertJsonPath('user.deactivated', true);

    expect($user->fresh()->isDeactivated())->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);

    $this->app['auth']->forgetGuards();
    $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertUnprocessable();
});

it('reactivates a deactivated user', function () {
    manager(StaffRole::Administrator);
    $user = User::factory()->withRole(StaffRole::Clerk)->deactivated()->create();

    $this->postJson('/api/v1/users/'.$user->ulid.'/reactivate')
        ->assertOk()
        ->assertJsonPath('user.deactivated', false);
});

it('resends an invitation for a user who has not set a password', function () {
    Notification::fake();
    manager(StaffRole::Administrator);
    $user = User::factory()->withRole(StaffRole::Clerk)->create(['password' => null]);

    $this->postJson('/api/v1/users/'.$user->ulid.'/resend-invitation')->assertOk();

    Notification::assertSentTo($user, PasswordLinkNotification::class);
});

it('resets two-step login and ends sessions', function () {
    manager(StaffRole::Administrator);
    $user = User::factory()->withRole(StaffRole::SeniorManager)->withTwoFactor()->create();
    $user->createToken('staff');

    $this->postJson('/api/v1/users/'.$user->ulid.'/reset-two-step')
        ->assertOk()
        ->assertJsonPath('user.two_factor_enabled', false);

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse()
        ->and($user->tokens()->count())->toBe(0);
});

it('does not let the last active super admin be deactivated or demoted', function () {
    $super = manager(StaffRole::SuperAdmin);

    $this->postJson('/api/v1/users/'.$super->ulid.'/deactivate')
        ->assertStatus(409)
        ->assertJsonPath('code', 'conflict');

    $this->patchJson('/api/v1/users/'.$super->ulid, [
        'name' => $super->name,
        'email' => $super->email,
        'role' => StaffRole::Administrator->value,
    ])->assertStatus(409);

    expect($super->fresh()->hasRole(StaffRole::SuperAdmin->value))->toBeTrue()
        ->and($super->fresh()->isDeactivated())->toBeFalse();
});

it('lets a super admin be deactivated when another active super admin remains', function () {
    manager(StaffRole::SuperAdmin);
    $other = User::factory()->withRole(StaffRole::SuperAdmin)->create();

    $this->postJson('/api/v1/users/'.$other->ulid.'/deactivate')
        ->assertOk()
        ->assertJsonPath('user.deactivated', true);
});

it('lists users for a super admin and an administrator', function (StaffRole $role) {
    manager($role);
    $clerk = User::factory()->withRole(StaffRole::Clerk)->create(['name' => 'Casey Clerk']);

    $this->getJson('/api/v1/users')
        ->assertOk()
        ->assertJsonFragment([
            'id' => $clerk->ulid,
            'email' => $clerk->email,
            'role' => StaffRole::Clerk->value,
        ]);
})->with([StaffRole::SuperAdmin, StaffRole::Administrator]);

it('shows one user for a super admin and an administrator', function (StaffRole $role) {
    manager($role);
    $clerk = User::factory()->withRole(StaffRole::Clerk)->create();

    $this->getJson('/api/v1/users/'.$clerk->ulid)
        ->assertOk()
        ->assertJsonPath('user.id', $clerk->ulid)
        ->assertJsonPath('user.email', $clerk->email);
})->with([StaffRole::SuperAdmin, StaffRole::Administrator]);

it('stops roles without user management from listing or opening users', function (StaffRole $role) {
    manager($role);
    $clerk = User::factory()->withRole(StaffRole::Clerk)->create();

    $this->getJson('/api/v1/users')->assertForbidden();
    $this->getJson('/api/v1/users/'.$clerk->ulid)->assertForbidden();
})->with([StaffRole::TransportManager, StaffRole::Clerk, StaffRole::SeniorManager]);

it('requires a signed-in user for every user management route', function () {
    $user = User::factory()->withRole(StaffRole::Clerk)->create();

    $this->getJson('/api/v1/users')->assertUnauthorized();
    $this->getJson('/api/v1/users/'.$user->ulid)->assertUnauthorized();
    $this->postJson('/api/v1/users', [
        'name' => 'X',
        'email' => 'x@example.test',
        'role' => StaffRole::Clerk->value,
    ])->assertUnauthorized();
    $this->patchJson('/api/v1/users/'.$user->ulid, [
        'name' => 'X',
        'email' => $user->email,
        'role' => StaffRole::Clerk->value,
    ])->assertUnauthorized();
    $this->postJson('/api/v1/users/'.$user->ulid.'/deactivate')->assertUnauthorized();
    $this->postJson('/api/v1/users/'.$user->ulid.'/reactivate')->assertUnauthorized();
    $this->postJson('/api/v1/users/'.$user->ulid.'/resend-invitation')->assertUnauthorized();
    $this->postJson('/api/v1/users/'.$user->ulid.'/reset-two-step')->assertUnauthorized();
});

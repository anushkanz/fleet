<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Access\Enums\StaffRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('does not seed a user when the roles and permissions are seeded', function () {
    $this->seed();

    expect(User::query()->count())->toBe(0)
        ->and(Role::query()->count())->toBe(5);
});

it('seeds the five staff roles and the permission catalogue', function () {
    expect(Role::query()->pluck('name')->sort()->values()->all())
        ->toBe(collect(StaffRole::cases())->map->value->sort()->values()->all())
        ->and(Permission::query()->pluck('name')->sort()->values()->all())
        ->toBe(collect(StaffPermission::cases())->map->value->sort()->values()->all());
});

it('gives each role the permissions from the business rules', function (StaffRole $role, array $expected) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    foreach (StaffPermission::cases() as $permission) {
        expect($user->can($permission->value))->toBe(in_array($permission, $expected, true));
    }
})->with(fn () => collect(StaffRole::cases())->mapWithKeys(
    fn (StaffRole $role) => [$role->value => [$role, $role->permissions()]],
));

it('keeps reviewing expenses as its own permission on the transport manager only', function (StaffRole $role) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    expect($user->can(StaffPermission::ExpensesReview->value))
        ->toBe($role === StaffRole::TransportManager);
})->with(StaffRole::cases());

it('lets only a super admin manage administrators', function (StaffRole $role) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    expect($user->can('manageAdministrators', User::class))
        ->toBe($role === StaffRole::SuperAdmin);
})->with(StaffRole::cases());

it('lets a super admin and an administrator manage users, and nobody else', function (StaffRole $role) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    expect($user->can('manageUsers', User::class))
        ->toBe(in_array($role, [StaffRole::SuperAdmin, StaffRole::Administrator], true));
})->with(StaffRole::cases());

it('does not let a super admin or an administrator change trips or expenses', function (StaffRole $role) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    expect($user->can(StaffPermission::TripsManage->value))->toBeFalse()
        ->and($user->can(StaffPermission::TripsEnter->value))->toBeFalse()
        ->and($user->can(StaffPermission::ExpensesManage->value))->toBeFalse()
        ->and($user->can(StaffPermission::ExpensesEnter->value))->toBeFalse()
        ->and($user->can(StaffPermission::ExpensesReview->value))->toBeFalse();
})->with([StaffRole::SuperAdmin, StaffRole::Administrator]);

it('creates a super admin from the command line', function () {
    $this->artisan('fleet:create-super-admin', [
        'email' => 'First.Super@Example.Test',
        '--name' => 'First Super',
        '--generate' => true,
    ])->assertSuccessful();

    $user = User::query()->where('email', 'first.super@example.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('First Super')
        ->and($user->hasRole(StaffRole::SuperAdmin->value))->toBeTrue()
        ->and($user->can('manageAdministrators', User::class))->toBeTrue();
});

it('can create another super admin later', function () {
    $this->artisan('fleet:create-super-admin', [
        'email' => 'first@example.test',
        '--name' => 'First Super',
        '--generate' => true,
    ])->assertSuccessful();

    $this->artisan('fleet:create-super-admin', [
        'email' => 'second@example.test',
        '--name' => 'Second Super',
        '--generate' => true,
    ])->assertSuccessful();

    expect(User::role(StaffRole::SuperAdmin->value)->count())->toBe(2);
});

it('rejects a duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.test']);

    $this->artisan('fleet:create-super-admin', [
        'email' => 'taken@example.test',
        '--name' => 'Taken',
        '--generate' => true,
    ])->assertFailed();

    expect(User::query()->count())->toBe(1);
});

it('refuses to create a super admin before the roles are seeded', function () {
    Role::query()->delete();

    $this->artisan('fleet:create-super-admin', [
        'email' => 'nobody@example.test',
        '--name' => 'Nobody',
        '--generate' => true,
    ])->assertFailed();

    expect(User::query()->count())->toBe(0);
});

it('stores a hashed password for a generated super admin', function () {
    $this->artisan('fleet:create-super-admin', [
        'email' => 'hash@example.test',
        '--name' => 'Hashed',
        '--generate' => true,
    ])->assertSuccessful();

    $user = User::query()->where('email', 'hash@example.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->password)->not->toBe('')
        ->and(Hash::isHashed($user->password))->toBeTrue();
});

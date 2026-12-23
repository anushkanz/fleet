<?php

namespace App\Modules\Access\Services;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Access\Enums\StaffRole;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionCatalogueSync
{
    public function sync(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (StaffPermission::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        foreach (StaffRole::cases() as $role) {
            $model = Role::findOrCreate($role->value, 'web');
            $model->syncPermissions(array_map(
                fn (StaffPermission $permission): string => $permission->value,
                $role->permissions(),
            ));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

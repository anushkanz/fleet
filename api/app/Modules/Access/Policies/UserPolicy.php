<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;

class UserPolicy
{
    public function manageAdministrators(User $actor): bool
    {
        return $actor->can(StaffPermission::AdministratorsManage->value);
    }

    public function manageUsers(User $actor): bool
    {
        return $actor->can(StaffPermission::UsersManage->value);
    }
}

<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Access\Enums\StaffRole;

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

    public function viewAny(User $actor): bool
    {
        return $this->manageUsers($actor);
    }

    public function view(User $actor, User $target): bool
    {
        return $this->manageUsers($actor);
    }

    public function create(User $actor, StaffRole $role): bool
    {
        if (! $this->manageUsers($actor)) {
            return false;
        }

        return ! $role->isAdministratorRole() || $this->manageAdministrators($actor);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->manageTarget($actor, $target);
    }

    public function deactivate(User $actor, User $target): bool
    {
        return $this->manageTarget($actor, $target);
    }

    public function reactivate(User $actor, User $target): bool
    {
        return $this->manageTarget($actor, $target);
    }

    public function resendInvitation(User $actor, User $target): bool
    {
        return $this->manageTarget($actor, $target);
    }

    public function resetTwoFactor(User $actor, User $target): bool
    {
        return $this->manageTarget($actor, $target);
    }

    private function manageTarget(User $actor, User $target): bool
    {
        if (! $this->manageUsers($actor)) {
            return false;
        }

        if ($this->targetIsAdministrator($target)) {
            return $this->manageAdministrators($actor);
        }

        return true;
    }

    private function targetIsAdministrator(User $target): bool
    {
        return $target->hasRole(StaffRole::SuperAdmin->value)
            || $target->hasRole(StaffRole::Administrator->value);
    }
}

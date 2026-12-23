<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;

class LastSuperAdmin
{
    public function isLastActive(User $user): bool
    {
        if (! $user->hasRole(StaffRole::SuperAdmin->value) || $user->isDeactivated()) {
            return false;
        }

        return $this->activeCount() <= 1;
    }

    public function wouldLoseLast(User $user, StaffRole $newRole): bool
    {
        return $this->isLastActive($user) && $newRole !== StaffRole::SuperAdmin;
    }

    private function activeCount(): int
    {
        $locked = User::role(StaffRole::SuperAdmin->value)
            ->whereNull('deactivated_at')
            ->lockForUpdate()
            ->get(['id']);

        return count($locked);
    }
}

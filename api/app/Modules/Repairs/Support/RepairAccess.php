<?php

namespace App\Modules\Repairs\Support;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;

class RepairAccess
{
    public static function canEnter(?User $user): bool
    {
        return (bool) $user?->can(StaffPermission::RepairsManage->value)
            || (bool) $user?->can(StaffPermission::RepairsEnter->value);
    }
}

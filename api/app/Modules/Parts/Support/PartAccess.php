<?php

namespace App\Modules\Parts\Support;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;

class PartAccess
{
    public static function canEnter(?User $user): bool
    {
        return (bool) $user?->can(StaffPermission::PartsManage->value)
            || (bool) $user?->can(StaffPermission::PartsEnter->value);
    }
}

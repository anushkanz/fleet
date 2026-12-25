<?php

namespace App\Modules\Services\Support;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;

class ServiceAccess
{
    public static function canEnter(?User $user): bool
    {
        return (bool) $user?->can(StaffPermission::ServicesManage->value)
            || (bool) $user?->can(StaffPermission::ServicesEnter->value);
    }
}

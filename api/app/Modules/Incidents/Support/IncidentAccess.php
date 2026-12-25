<?php

namespace App\Modules\Incidents\Support;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;

class IncidentAccess
{
    public static function canEnter(?User $user): bool
    {
        return (bool) $user?->can(StaffPermission::IncidentsManage->value)
            || (bool) $user?->can(StaffPermission::IncidentsEnter->value);
    }
}

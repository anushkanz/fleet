<?php

namespace App\Modules\Files\Support;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;

class FileAccess
{
    public static function canUpload(?User $user): bool
    {
        return self::hasAny($user, [
            StaffPermission::DocumentsManage,
            StaffPermission::InvoicesEnter,
            StaffPermission::ExpensesManage,
            StaffPermission::ExpensesEnter,
        ]);
    }

    public static function canOpen(?User $user): bool
    {
        return self::canUpload($user) || self::hasAny($user, [StaffPermission::InvoicesView]);
    }

    /** @param  list<StaffPermission>  $permissions */
    private static function hasAny(?User $user, array $permissions): bool
    {
        if ($user === null) {
            return false;
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission->value)) {
                return true;
            }
        }

        return false;
    }
}

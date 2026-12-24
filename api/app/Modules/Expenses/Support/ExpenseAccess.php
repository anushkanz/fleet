<?php

namespace App\Modules\Expenses\Support;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;

class ExpenseAccess
{
    public static function canEnter(?User $user): bool
    {
        return $user?->can(StaffPermission::ExpensesManage->value)
            || $user?->can(StaffPermission::ExpensesEnter->value)
            || $user?->can(StaffPermission::InvoicesEnter->value);
    }

    public static function canViewInvoices(?User $user): bool
    {
        return self::canEnter($user) || $user?->can(StaffPermission::InvoicesView->value);
    }

    public static function canManage(?User $user): bool
    {
        return (bool) $user?->can(StaffPermission::ExpensesManage->value);
    }
}

<?php

namespace App\Modules\Access\Enums;

enum StaffRole: string
{
    case SuperAdmin = 'super_admin';
    case Administrator = 'administrator';
    case TransportManager = 'transport_manager';
    case Clerk = 'clerk';
    case SeniorManager = 'senior_manager';

    public function requiresTwoFactor(): bool
    {
        return match ($this) {
            self::SuperAdmin, self::Administrator, self::SeniorManager => true,
            self::TransportManager, self::Clerk => false,
        };
    }

    public function isAdministratorRole(): bool
    {
        return $this === self::SuperAdmin || $this === self::Administrator;
    }

    /** @return list<StaffPermission> */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => [...self::Administrator->permissions(), StaffPermission::AdministratorsManage],
            self::Administrator => [
                StaffPermission::UsersManage,
                StaffPermission::PermissionsManage,
                StaffPermission::ListsManage,
                StaffPermission::SettingsManage,
            ],
            self::TransportManager => [
                StaffPermission::VehiclesManage,
                StaffPermission::DriversManage,
                StaffPermission::JobsManage,
                StaffPermission::TripsManage,
                StaffPermission::FuelManage,
                StaffPermission::RepairsManage,
                StaffPermission::ServicesManage,
                StaffPermission::PartsManage,
                StaffPermission::IncidentsManage,
                StaffPermission::DocumentsManage,
                StaffPermission::ExpensesManage,
                StaffPermission::ExpensesReview,
                StaffPermission::MonthsClose,
                StaffPermission::ReportsView,
                StaffPermission::ReportsExport,
            ],
            self::Clerk => [
                StaffPermission::TripsEnter,
                StaffPermission::FuelEnter,
                StaffPermission::ExpensesEnter,
                StaffPermission::InvoicesEnter,
                StaffPermission::RepairsEnter,
                StaffPermission::ServicesEnter,
                StaffPermission::PartsEnter,
                StaffPermission::IncidentsEnter,
            ],
            self::SeniorManager => [
                StaffPermission::ReportsView,
                StaffPermission::ReportsExport,
                StaffPermission::InvoicesView,
                StaffPermission::HistoryView,
            ],
        };
    }
}

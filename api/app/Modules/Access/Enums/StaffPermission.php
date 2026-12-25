<?php

namespace App\Modules\Access\Enums;

/**
 * Permission catalogue taken from docs/00-goals/rules.md.
 * Reviewing expenses is its own permission so it can move to another role later.
 */
enum StaffPermission: string
{
    case UsersManage = 'users.manage';
    case AdministratorsManage = 'administrators.manage';
    case PermissionsManage = 'permissions.manage';
    case ListsManage = 'lists.manage';
    case SettingsManage = 'settings.manage';
    case VehiclesManage = 'vehicles.manage';
    case DriversManage = 'drivers.manage';
    case JobsManage = 'jobs.manage';
    case TripsManage = 'trips.manage';
    case TripsEnter = 'trips.enter';
    case FuelManage = 'fuel.manage';
    case FuelEnter = 'fuel.enter';
    case RepairsManage = 'repairs.manage';
    case RepairsEnter = 'repairs.enter';
    case ServicesManage = 'services.manage';
    case ServicesEnter = 'services.enter';
    case PartsManage = 'parts.manage';
    case PartsEnter = 'parts.enter';
    case IncidentsManage = 'incidents.manage';
    case IncidentsEnter = 'incidents.enter';
    case DocumentsManage = 'documents.manage';
    case ExpensesManage = 'expenses.manage';
    case ExpensesEnter = 'expenses.enter';
    case ExpensesReview = 'expenses.review';
    case InvoicesEnter = 'invoices.enter';
    case InvoicesView = 'invoices.view';
    case MonthsClose = 'months.close';
    case ReportsView = 'reports.view';
    case ReportsExport = 'reports.export';
    case HistoryView = 'history.view';
}

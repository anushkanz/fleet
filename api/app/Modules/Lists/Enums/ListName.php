<?php

namespace App\Modules\Lists\Enums;

enum ListName: string
{
    case VehicleTypes = 'vehicle-types';
    case VehicleGroups = 'vehicle-groups';
    case FuelTypes = 'fuel-types';
    case ExpenseCategories = 'expense-categories';
    case Suppliers = 'suppliers';
    case Garages = 'garages';
}

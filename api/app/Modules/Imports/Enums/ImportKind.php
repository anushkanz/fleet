<?php

namespace App\Modules\Imports\Enums;

use App\Modules\Access\Enums\StaffPermission;

enum ImportKind: string
{
    case Vehicles = 'vehicles';
    case Drivers = 'drivers';
    case Documents = 'documents';

    public function permission(): StaffPermission
    {
        return match ($this) {
            self::Vehicles => StaffPermission::VehiclesManage,
            self::Drivers => StaffPermission::DriversManage,
            self::Documents => StaffPermission::DocumentsManage,
        };
    }

    /** @return list<string> */
    public function headers(): array
    {
        return match ($this) {
            self::Vehicles => [
                'registration_number',
                'vehicle_type',
                'vehicle_group',
                'fuel_type',
                'ownership',
                'status',
                'tank_size',
                'current_mileage',
            ],
            self::Drivers => [
                'name',
                'contact_details',
                'licence_number',
                'licence_classes',
                'licence_expiry',
            ],
            self::Documents => [
                'registration_number',
                'type',
                'number',
                'starts_on',
                'expires_on',
                'file_name',
            ],
        };
    }
}

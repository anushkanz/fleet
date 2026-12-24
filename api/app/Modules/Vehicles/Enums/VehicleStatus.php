<?php

namespace App\Modules\Vehicles\Enums;

enum VehicleStatus: string
{
    case Available = 'available';
    case InUse = 'in_use';
    case UnderRepair = 'under_repair';
    case Disposed = 'disposed';
}

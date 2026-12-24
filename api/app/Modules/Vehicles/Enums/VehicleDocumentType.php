<?php

namespace App\Modules\Vehicles\Enums;

enum VehicleDocumentType: string
{
    case Registration = 'registration';
    case Insurance = 'insurance';
    case RevenueLicence = 'revenue_licence';
    case EmissionTest = 'emission_test';
}

<?php

namespace App\Modules\Incidents\Enums;

enum FineIssuedBy: string
{
    case Police = 'police';
    case Court = 'court';
    case Other = 'other';
}

<?php

namespace App\Modules\Fuel\Enums;

enum FuelMethod: string
{
    case Card = 'card';
    case Coupon = 'coupon';
    case Cash = 'cash';
}
